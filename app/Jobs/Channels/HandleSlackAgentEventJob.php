<?php

namespace App\Jobs\Channels;

use App\Contracts\Channels\SlackWorkspace;
use App\Enums\Queue;
use App\Jobs\Assistant\HandleSlackMessageJob;
use App\Models\Assistant\AssistantSlackInstall;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Slack\SlackEvents;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A Slack event for agents (a mention, a reply in an agent's thread, a DM
 * for an agent), on the platform's Slack app or an agent's own: Slack wants
 * an answer within three seconds, so routing and starting the turn happen
 * here. On the platform's app, a DM that turns out not to be for any agent
 * goes on to the assistant, as before agents existed.
 *
 * One try: the event is recorded as received before anything is posted, so
 * a retry would find it already handled.
 */
class HandleSlackAgentEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  string  $connectionType  the Slack app's morph alias (`slack_install`, `slack_app`)
     * @param  array<string, mixed>  $event
     */
    public function __construct(public string $connectionType, public string $connectionId, public string $eventId, public array $event)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public static function for(SlackWorkspace&Model $connection, string $eventId, array $event): self
    {
        return new self($connection->getMorphClass(), (string) $connection->getKey(), $eventId, $event);
    }

    public function handle(SlackEvents $events, ChannelInbox $inbox): void
    {
        $class = Relation::getMorphedModel($this->connectionType);
        $connection = $class === null ? null : $class::query()->find($this->connectionId);

        if (! $connection instanceof SlackWorkspace) {
            return;
        }

        $message = $events->toInbound($connection, $this->eventId, $this->event);

        if (! $inbox->receive($message) && $message->isDirect && $connection instanceof AssistantSlackInstall) {
            HandleSlackMessageJob::dispatch($connection->slack_team_id, $this->event);
        }
    }
}
