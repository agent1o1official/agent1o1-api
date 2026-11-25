<?php

namespace App\Jobs\Channels;

use App\Enums\Queue;
use App\Jobs\Assistant\HandleSlackMessageJob;
use App\Models\Assistant\AssistantSlackInstall;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Slack\SlackEvents;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A Slack event for agents (a mention, a reply in an agent's thread, a DM
 * that names an agent): Slack wants an answer within three seconds, so
 * routing and starting the turn happen here. A DM that turns out not to be
 * for any agent goes on to the assistant, as before agents existed.
 *
 * One try: the event is recorded as received before anything is posted, so
 * a retry would find it already handled.
 */
class HandleSlackAgentEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $event
     */
    public function __construct(public string $teamId, public string $eventId, public array $event)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(SlackEvents $events, ChannelInbox $inbox): void
    {
        $install = AssistantSlackInstall::query()->where('slack_team_id', $this->teamId)->first();

        if ($install === null) {
            return;
        }

        $message = $events->toInbound($install, $this->eventId, $this->event);

        if (! $inbox->receive($message) && $message->isDirect) {
            HandleSlackMessageJob::dispatch($this->teamId, $this->event);
        }
    }
}
