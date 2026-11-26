<?php

namespace App\Services\Channels;

use App\Jobs\Channels\StreamChannelReplyJob;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use App\Models\Runs\Run;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * A channel turn's reply as it is written, so the placeholder can show it
 * (`StreamChannelReplyJob`). Text is gathered here from the turn's deltas;
 * an edit is queued at most once per interval, never more than one at a
 * time. Edits and the final reply share a lock (`whileReplying()`), and an
 * edit only lands while the placeholder is still a placeholder, so a late
 * edit can't overwrite the finished answer.
 */
class ReplyStreams
{
    private const int TTL_SECONDS = 900;

    public function __construct(private readonly ChannelAdapters $adapters) {}

    public function append(Run $run, string $text): void
    {
        if (! config('channels.streaming.enabled') || $text === '' || $this->conversationId($run) === null) {
            return;
        }

        $key = $this->key($run->id, 'text');
        Cache::put($key, Cache::get($key, '').$text, self::TTL_SECONDS);

        $interval = (float) config('channels.streaming.interval_seconds');
        $last = (float) Cache::get($this->key($run->id, 'at'), 0);

        if (microtime(true) - $last < $interval || ! Cache::add($this->key($run->id, 'queued'), true, 60)) {
            return;
        }

        Cache::put($this->key($run->id, 'at'), microtime(true), self::TTL_SECONDS);

        StreamChannelReplyJob::dispatch($run->id);
    }

    /**
     * The reply so far, taking the queued flag so the next delta can queue
     * another edit.
     */
    public function take(string $runId): string
    {
        Cache::forget($this->key($runId, 'queued'));

        return (string) Cache::get($this->key($runId, 'text'), '');
    }

    /**
     * Runs `$callback` holding the reply's lock: blocking for the final
     * reply, which must land; skipped for an edit when it's taken.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T|null
     */
    public function whileReplying(string $runId, Closure $callback, bool $wait = true): mixed
    {
        $lock = Cache::lock("channel-reply:{$runId}", 30);

        if (! $wait) {
            return $lock->get($callback) ?: null;
        }

        return $lock->block(15, $callback);
    }

    public function forget(string $runId): void
    {
        foreach (['text', 'at', 'queued', 'conversation'] as $part) {
            Cache::forget($this->key($runId, $part));
        }
    }

    /**
     * The conversation a channel turn replies into, when its channel can
     * edit a message and a placeholder was posted; looked up once a turn.
     */
    public function conversationId(Run $run): ?string
    {
        $id = Cache::remember($this->key($run->id, 'conversation'), self::TTL_SECONDS, function () use ($run): string {
            $marker = ChannelMessage::query()->where('idempotency_key', ReplyKeys::turn($run->id))->first(['conversation_id']);
            $conversation = $marker?->conversation_id === null ? null : ChannelConversation::query()->find($marker->conversation_id);

            $streams = $conversation !== null
                && ($this->adapters->tryFor($conversation->channel)?->canEdit() ?? false)
                && ChannelMessage::query()->where('idempotency_key', ReplyKeys::placeholder($run->id))->exists();

            return $streams ? $conversation->id : '';
        });

        return $id === '' ? null : $id;
    }

    private function key(string $runId, string $part): string
    {
        return "channel-stream:{$runId}:{$part}";
    }
}
