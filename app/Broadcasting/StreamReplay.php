<?php

namespace App\Broadcasting;

use Illuminate\Contracts\Cache\Repository;
use Throwable;

/**
 * What a live stream sent, kept briefly so a subscriber that missed some of
 * it (a gap in `seq`, a dropped socket, a reconnect) can catch up from the
 * catch-up endpoints instead of waiting for the stored reply.
 *
 * Kept in the default cache store, one key per event, with plain gets and
 * puts only (no store-specific commands):
 *
 * - `stream:{id}:{seq}`: the event's name (`broadcastAs`) and payload
 *   (`broadcastWith`), up to `MAX_EVENTS` per stream.
 * - `stream:{id}:head`: the last `seq` sent, kept moving past the cap so a
 *   resumed stream never reuses a number.
 * - `stream:{id}:done`: the stream finished (it is cleared if it resumes).
 * - `stream:{id}:truncated`: events past the cap were not kept: the stored
 *   reply is the way to get the rest.
 *
 * Every write refreshes its key's `TTL_SECONDS`. Recording is best-effort:
 * a cache that cannot be reached is reported, never thrown into the turn.
 */
final class StreamReplay
{
    /**
     * How long a stream stays replayable after its last event.
     */
    public const int TTL_SECONDS = 900;

    /**
     * Most events kept per stream.
     */
    public const int MAX_EVENTS = 500;

    public function __construct(private readonly Repository $cache) {}

    /**
     * Opens `$streamId` for writing and returns its last `seq`, 0 for a new
     * stream: a stream resumed later (a turn continued after approvals)
     * carries on numbering where it stopped.
     */
    public function resume(string $streamId): int
    {
        try {
            $this->cache->forget($this->key($streamId, 'done'));

            return (int) $this->cache->get($this->key($streamId, 'head'), 0);
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /**
     * Keeps `$event`, already numbered by its `LiveStream`.
     */
    public function record(string $streamId, StreamEvent $event): void
    {
        if ($event->seq === null) {
            return;
        }

        try {
            if ($event->seq <= self::MAX_EVENTS) {
                $this->cache->put($this->key($streamId, (string) $event->seq), [
                    'event' => $event->broadcastAs(),
                    'data' => $event->broadcastWith(),
                ], self::TTL_SECONDS);
            } else {
                $this->cache->put($this->key($streamId, 'truncated'), true, self::TTL_SECONDS);
            }

            $this->cache->put($this->key($streamId, 'head'), $event->seq, self::TTL_SECONDS);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Marks `$streamId` finished: nothing more will be sent on it.
     */
    public function finish(string $streamId): void
    {
        try {
            $this->cache->put($this->key($streamId, 'done'), true, self::TTL_SECONDS);
            $this->cache->put($this->key($streamId, 'head'), $this->head($streamId), self::TTL_SECONDS);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * The last `seq` sent on `$streamId`, 0 when nothing was (or it expired).
     */
    public function head(string $streamId): int
    {
        return (int) $this->cache->get($this->key($streamId, 'head'), 0);
    }

    /**
     * The events of `$streamId` after `$afterSeq`, in order. `truncated` is
     * true when some of them are no longer kept (past the cap, or expired),
     * in which case the client should refetch the stored message instead.
     *
     * @return array{events: list<array{seq: int, event: string, data: array<string, mixed>}>, head: int, done: bool, truncated: bool}
     */
    public function since(string $streamId, int $afterSeq): array
    {
        $head = $this->head($streamId);
        $truncated = (bool) $this->cache->get($this->key($streamId, 'truncated'), false);
        $last = min($head, self::MAX_EVENTS);
        $events = [];

        if ($afterSeq < $last) {
            $keys = array_map(
                fn (int $seq): string => $this->key($streamId, (string) $seq),
                range($afterSeq + 1, $last),
            );

            foreach (array_values($this->cache->many($keys)) as $offset => $stored) {
                if (! is_array($stored)) {
                    $truncated = true;

                    continue;
                }

                $events[] = [
                    'seq' => $afterSeq + 1 + $offset,
                    'event' => (string) $stored['event'],
                    'data' => (array) $stored['data'],
                ];
            }
        }

        return [
            'events' => $events,
            'head' => $head,
            'done' => (bool) $this->cache->get($this->key($streamId, 'done'), false),
            'truncated' => $truncated,
        ];
    }

    private function key(string $streamId, string $suffix): string
    {
        return "stream:{$streamId}:{$suffix}";
    }
}
