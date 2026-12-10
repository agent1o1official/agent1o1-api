<?php

namespace App\Listeners\Channels;

use App\Events\Agents\AgentTurnDelta;
use App\Models\Runs\Run;
use App\Services\Channels\ReplyStreams;

/**
 * Hands each chunk of a turn's reply to `ReplyStreams`, which shows it in
 * the channel's placeholder as it is written. Runs inline in the turn's
 * job: it only gathers text and, now and then, queues an edit.
 */
class StreamChannelReplies
{
    public function __construct(private readonly ReplyStreams $streams) {}

    public function handle(AgentTurnDelta $event): void
    {
        $this->streams->append(Run::of($event->run), $event->text);
    }
}
