<?php

namespace App\Jobs\Channels;

use App\Enums\Queue;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Slack\SlackMarkdown;
use App\Services\Channels\Slack\SlackResponseUrl;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Someone picked which agent should answer a message: the message goes on
 * to that agent. Queued, since starting the turn calls Slack a few times and
 * the click must be answered within three seconds.
 */
class HandleSlackAgentChoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public string $messageId,
        public string $deploymentId,
        public string $slackUserId,
        public string $responseUrl,
    ) {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(ChannelInbox $inbox, SlackResponseUrl $responses): void
    {
        $record = ChannelMessage::query()->find($this->messageId);
        $deployment = ChannelDeployment::query()->with(['agent', 'connection'])->find($this->deploymentId);

        if ($record === null || $deployment?->agent === null) {
            $responses->tell($this->responseUrl, 'That agent is no longer available here.');

            return;
        }

        $problem = $inbox->receiveChoice($record, $deployment, $this->slackUserId);

        $problem === null
            ? $responses->settle($this->responseUrl, 'Asking *'.SlackMarkdown::escape($deployment->agent->name).'*')
            : $responses->tell($this->responseUrl, $problem);
    }
}
