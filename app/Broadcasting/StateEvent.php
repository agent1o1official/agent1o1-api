<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * "This thing is now in this state": a run, a node, a message, a pending
 * approval. One of the three kinds of real-time event (see `StreamEvent`
 * and `SignalEvent` for the others).
 *
 * - Queued and retried (`BroadcastsReliably`): it must arrive, and only after
 *   the transaction that produced it commits.
 * - Snapshotted: a subclass builds its payload in its constructor, then calls
 *   `parent::__construct()`, which stamps `emitted_at`. The queued job may
 *   run after the model has moved on; the payload still says what was true
 *   when the change happened, and a subscriber drops anything older than
 *   what it already shows.
 * - Supersedable: an event that names a `supersedeKey()` and is not final is
 *   skipped when a newer one for the same key was emitted before its job
 *   ran: a step that went running → completed in a few milliseconds sends
 *   only "completed" rather than flooding a canvas with stale states.
 * - Rescued (`ShouldRescue`): a broadcaster that cannot be reached is
 *   reported, never thrown into the save that announced the change.
 * - Size-safe: the payload is cut to fit Reverb's limit (`PayloadSize`).
 */
abstract class StateEvent implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsReliably, Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Version of the payload envelope, sent as `v`.
     */
    public const int VERSION = 1;

    /**
     * Milliseconds since the epoch when the change happened.
     */
    public int $emittedAt = 0;

    public function __construct()
    {
        $this->emittedAt = (int) (microtime(true) * 1000);

        $key = $this->supersedeKey();

        if ($key === null) {
            return;
        }

        try {
            Cache::put(self::latestKey($key), $this->emittedAt, now()->addMinutes(10));
        } catch (Throwable $exception) {
            // Without the marker an older state may still be sent; it is
            // never worth failing the change being announced.
            report($exception);
        }
    }

    /**
     * Where the event goes. Build names with `Channels`, never inline.
     *
     * @return array<int, Channel>
     */
    abstract protected function channels(): array;

    /**
     * What the event says, without the envelope fields `v` and `emitted_at`.
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    abstract public function broadcastAs(): string;

    /**
     * Identifies the thing whose state this is, for skipping stale events.
     * Null: every event is sent.
     */
    protected function supersedeKey(): ?string
    {
        return null;
    }

    /**
     * A final state (completed, failed…) is always sent, even when newer.
     */
    protected function isFinal(): bool
    {
        return true;
    }

    /**
     * @return array<int, Channel>
     */
    final public function broadcastOn(): array
    {
        return $this->isSuperseded() ? [] : $this->channels();
    }

    /**
     * @return array<string, mixed>
     */
    final public function broadcastWith(): array
    {
        return PayloadSize::fit([
            ...$this->payload(),
            'v' => self::VERSION,
            'emitted_at' => $this->emittedAt ?: (int) (microtime(true) * 1000),
        ]);
    }

    private function isSuperseded(): bool
    {
        $key = $this->supersedeKey();

        if ($key === null || $this->isFinal() || $this->emittedAt === 0) {
            return false;
        }

        try {
            return (int) Cache::get(self::latestKey($key), 0) > $this->emittedAt;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private static function latestKey(string $key): string
    {
        return "broadcasts:latest:{$key}";
    }
}
