<?php

namespace App\Services\Channels;

use App\Contracts\Channels\SendsFiles;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Models\Artifacts\Artifact;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use App\Models\Runs\Run;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a reply into a conversation once. Each reply has an idempotency key
 * (`run:<id>:final`, say): a key already sent is skipped, so a retried job or
 * a repeated event can't post twice. A reply can take over a placeholder
 * posted earlier (`run:<id>:placeholder`) by editing it instead of posting.
 *
 * A failure that may pass (a rate limit, the channel's outage, a timeout) is
 * rethrown for the job to retry later; any other is recorded on the row
 * (status, attempts, error) and reported, never thrown: a channel that
 * refuses must not fail the agent's turn.
 */
class ChannelOutbox
{
    /** Most files a turn posts after its reply; the rest stay in the app. */
    public const int MAX_FILES = 10;

    public function __construct(private readonly ChannelAdapters $adapters) {}

    /**
     * Posts the files the agent exported during `$run` (its newest version
     * of each) after its reply, where the channel can take files. Each once,
     * with the same retry rules as a reply; files the person sent aren't
     * sent back.
     */
    public function sendFiles(ChannelConversation $conversation, Run $run): void
    {
        $adapter = $this->adapters->for($conversation->channel);

        if (! $adapter instanceof SendsFiles) {
            return;
        }

        $artifacts = Artifact::query()
            ->where('run_id', $run->id)
            ->whereNull('agent_message_id')
            ->orderBy('created_at')
            ->get()
            ->groupBy('group_id')
            ->map(fn ($versions): Artifact => $versions->sortByDesc('version')->first())
            ->filter(fn (Artifact $artifact): bool => $adapter->canSendFile($artifact))
            ->take(self::MAX_FILES);

        foreach ($artifacts as $artifact) {
            $this->sendFile($conversation, $adapter, ReplyKeys::file($run->id, $artifact->id), $artifact);
        }
    }

    private function sendFile(ChannelConversation $conversation, SendsFiles $adapter, string $key, Artifact $artifact): void
    {
        $row = $this->row($conversation, $key);

        if ($row->status === ChannelMessageStatus::Sent) {
            return;
        }

        $row->forceFill(['attempts' => $row->attempts + 1])->save();

        try {
            $messageId = $adapter->sendFile($conversation, $artifact, (string) Storage::disk($artifact->disk)->get($artifact->path));
        } catch (ChannelApiException $e) {
            $this->fail($row, $e);

            if ($e->isRetryable()) {
                throw $e;
            }

            report($e);

            return;
        } catch (Throwable $e) {
            $this->fail($row, $e);
            report($e);

            return;
        }

        $row->forceFill(['status' => ChannelMessageStatus::Sent, 'external_message_id' => $messageId, 'error' => null])->save();
    }

    /**
     * @param  string|null  $replacing  the key of a placeholder this reply should edit, when it's still unused
     */
    public function send(ChannelConversation $conversation, string $key, ChannelReply $reply, ?string $replacing = null): ?ChannelMessage
    {
        $row = $this->row($conversation, $key);

        if ($row->status === ChannelMessageStatus::Sent) {
            return $row;
        }

        $placeholder = $replacing === null ? null : ChannelMessage::query()
            ->where('idempotency_key', $replacing)
            ->where('status', ChannelMessageStatus::Sent)
            ->first();

        $row->forceFill(['attempts' => $row->attempts + 1])->save();

        try {
            $messageId = $this->deliver($conversation, $reply->tracking(new SentParts($row)), $placeholder);
        } catch (ConnectionException) {
            $e = new ChannelApiException($conversation->channel->value, 'send', ChannelApiException::CONNECTION_FAILED);
            $this->fail($row, $e);

            throw $e;
        } catch (ChannelApiException $e) {
            $this->fail($row, $e);

            if ($e->isRetryable()) {
                throw $e;
            }

            report($e);

            return $row;
        } catch (Throwable $e) {
            $this->fail($row, $e);
            report($e);

            return $row;
        }

        $row->forceFill(['status' => ChannelMessageStatus::Sent, 'external_message_id' => $messageId, 'error' => null])->save();

        return $row;
    }

    /**
     * Edits the placeholder into the reply while it's still unused, else
     * posts the reply. A placeholder the channel won't edit any more
     * (deleted, too old) is left as it is and the reply posted under it,
     * unless part of the reply already went out: posting it whole then
     * would repeat that part.
     *
     * A retry carries on the way the reply started, so the parts already
     * sent are skipped rather than sent again.
     */
    private function deliver(ChannelConversation $conversation, ChannelReply $reply, ?ChannelMessage $placeholder): string
    {
        $adapter = $this->adapters->for($conversation->channel);
        $parts = $reply->sentParts();
        $editable = $placeholder !== null && ! ($placeholder->payload['replaced'] ?? false) && $placeholder->external_message_id !== null;

        if ($parts->mode() === SentParts::POST || ($parts->mode() === null && ! $editable)) {
            $parts->begin(SentParts::POST);

            return $adapter->post($conversation, $reply);
        }

        if (! $editable) {
            throw new ChannelApiException($conversation->channel->value, 'update', 'placeholder_gone');
        }

        $parts->begin(SentParts::EDIT);

        try {
            $adapter->update($conversation, $placeholder->external_message_id, $reply);
        } catch (ChannelApiException $e) {
            if ($e->isRetryable() || $parts->started()) {
                throw $e;
            }

            $parts->begin(SentParts::POST);

            return $adapter->post($conversation, $reply);
        }

        $placeholder->forceFill(['payload' => [...($placeholder->payload ?? []), 'replaced' => true]])->save();

        return $placeholder->external_message_id;
    }

    /**
     * Edits the message already sent as `$key` (a placeholder) to show
     * `$reply`, while no reply has taken it over yet. Best effort: false
     * when there was nothing to edit or the channel refused.
     */
    public function revise(ChannelConversation $conversation, string $key, ChannelReply $reply): bool
    {
        $sent = ChannelMessage::query()
            ->where('idempotency_key', $key)
            ->where('status', ChannelMessageStatus::Sent)
            ->first();

        if ($sent === null || ($sent->payload['replaced'] ?? false) || $sent->external_message_id === null) {
            return false;
        }

        try {
            $this->adapters->for($conversation->channel)->update($conversation, $sent->external_message_id, $reply);
        } catch (ChannelApiException $e) {
            if (! $e->isRetryable()) {
                report($e);
            }

            return false;
        } catch (ConnectionException) {
            return false;
        }

        return true;
    }

    /**
     * Records `$key` without posting anything (a turn's marker: see
     * `ReplyKeys::turn()`).
     */
    public function mark(ChannelConversation $conversation, string $key): void
    {
        $row = $this->row($conversation, $key);

        if ($row->status !== ChannelMessageStatus::Sent) {
            $row->forceFill(['status' => ChannelMessageStatus::Sent])->save();
        }
    }

    private function row(ChannelConversation $conversation, string $key): ChannelMessage
    {
        ChannelMessage::query()->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'channel' => $conversation->channel->value,
            'direction' => ChannelMessageDirection::Outbound->value,
            'idempotency_key' => $key,
            'conversation_id' => $conversation->id,
            'status' => ChannelMessageStatus::Pending->value,
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ChannelMessage::query()->where('idempotency_key', $key)->sole();
    }

    private function fail(ChannelMessage $row, Throwable $e): void
    {
        $row->forceFill(['status' => ChannelMessageStatus::Failed, 'error' => Str::limit($e->getMessage(), 1000)])->save();
    }
}
