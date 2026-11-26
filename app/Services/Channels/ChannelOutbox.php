<?php

namespace App\Services\Channels;

use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a reply into a conversation once. Each reply has an idempotency key
 * (`run:<id>:final`, say): a key already sent is skipped, so a retried job or
 * a repeated event can't post twice. A reply can take over a placeholder
 * posted earlier (`run:<id>:placeholder`) by editing it instead of posting.
 *
 * A rate limit is rethrown for the job to retry later; any other failure is
 * recorded on the row (status, attempts, error) and reported, never thrown:
 * a channel that is down must not fail the agent's turn.
 */
class ChannelOutbox
{
    public function __construct(private readonly ChannelAdapters $adapters) {}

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
            $adapter = $this->adapters->for($conversation->channel);

            if ($placeholder !== null && ! ($placeholder->payload['replaced'] ?? false) && $placeholder->external_message_id !== null) {
                $adapter->update($conversation, $placeholder->external_message_id, $reply);
                $placeholder->forceFill(['payload' => [...($placeholder->payload ?? []), 'replaced' => true]])->save();
                $messageId = $placeholder->external_message_id;
            } else {
                $messageId = $adapter->post($conversation, $reply);
            }
        } catch (ChannelApiException $e) {
            $this->fail($row, $e);

            if ($e->isRateLimited()) {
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
            if (! $e->isRateLimited()) {
                report($e);
            }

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
