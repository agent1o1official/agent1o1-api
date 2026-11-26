<?php

namespace App\Jobs\Channels;

use App\Enums\Queue;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Services\Channels\ChannelAdapters;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\ChannelReply;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Someone picked which agent should answer a message: the message goes on
 * to that agent. When it can't (someone else's message, already picked, the
 * agent was removed), the reason is posted in the message's thread.
 */
class HandleAgentChoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public string $messageId,
        public string $deploymentId,
        public string $externalUserId,
    ) {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(ChannelInbox $inbox, ChannelAdapters $adapters): void
    {
        $record = ChannelMessage::query()->find($this->messageId);
        $deployment = ChannelDeployment::query()->with(['agent', 'connection'])->find($this->deploymentId);

        if ($record === null || $deployment === null) {
            return;
        }

        $problem = $inbox->receiveChoice($record, $deployment, $this->externalUserId);
        $message = $problem === null ? null : $inbox->messageFor($record, $deployment);

        if ($message !== null) {
            $adapters->for($message->channel)->respond($message, ChannelReply::text($problem));
        }
    }
}
