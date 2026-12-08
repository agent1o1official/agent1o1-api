<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * "Something changed: refetch it." Carries ids and a reason, never the
 * content itself, which the subscriber loads through the API with its own
 * permissions. One of the three kinds of real-time event (see `StateEvent`
 * and `StreamEvent`).
 *
 * - Sent immediately and rescued (`ShouldRescue`): a broadcaster that cannot
 *   be reached is reported, never thrown into the request that made the
 *   change (a comment is saved once, however Reverb is doing).
 * - Size-safe: the payload is cut to fit Reverb's limit (`PayloadSize`).
 */
abstract class SignalEvent implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    /**
     * Version of the payload envelope, sent as `v`.
     */
    public const int VERSION = 1;

    /**
     * Where the event goes. Build names with `Channels`, never inline.
     *
     * @return array<int, Channel>
     */
    abstract protected function channels(): array;

    /**
     * What the event says, without the envelope fields.
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    abstract public function broadcastAs(): string;

    /**
     * @return array<int, Channel>
     */
    final public function broadcastOn(): array
    {
        return $this->channels();
    }

    /**
     * @return array<string, mixed>
     */
    final public function broadcastWith(): array
    {
        return PayloadSize::fit([
            ...$this->payload(),
            'v' => self::VERSION,
            'emitted_at' => (int) (microtime(true) * 1000),
        ]);
    }
}
