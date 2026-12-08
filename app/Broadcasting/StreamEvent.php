<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Part of a live stream: a chunk of a reply as it is written, reasoning,
 * tool activity, a turn's status. One of the three kinds of real-time event
 * (see `StateEvent` and `SignalEvent`).
 *
 * - Sent immediately (`ShouldBroadcastNow`): late text is useless, so it is
 *   never queued or retried. The finished reply is stored regardless, so a
 *   lost chunk costs the live view, never the answer.
 * - Rescued (`ShouldRescue`): a broadcaster that cannot be reached is
 *   reported, never thrown into the turn that is streaming.
 * - Sequenced: `LiveStream` numbers each event of one stream (`seq`), so a
 *   subscriber that sees a gap, or reconnects, can fetch what it missed.
 * - Size-safe: the payload is cut to fit Reverb's limit (`PayloadSize`).
 */
abstract class StreamEvent implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    /**
     * Version of the payload envelope, sent as `v`.
     */
    public const int VERSION = 1;

    /**
     * Position in its stream, from 1. Null when sent outside a `LiveStream`.
     */
    public ?int $seq = null;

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

    public function sequenced(int $seq): static
    {
        $this->seq = $seq;

        return $this;
    }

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
        $payload = [
            ...$this->payload(),
            'v' => self::VERSION,
            'emitted_at' => (int) (microtime(true) * 1000),
        ];

        if ($this->seq !== null) {
            $payload['seq'] = $this->seq;
        }

        return PayloadSize::fit($payload);
    }
}
