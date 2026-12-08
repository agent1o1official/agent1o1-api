<?php

namespace App\Jobs\Channels;

use App\Contracts\Channels\SlackWorkspace;
use App\Enums\Queue;
use App\Services\Channels\Slack\SlackAssistantThreads;
use App\Services\Channels\Slack\SlackLinkPreviews;
use App\Services\Channels\Slack\SlackWorkflowSteps;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A Slack event about the app itself rather than a message for an agent,
 * on the platform's Slack app or an agent's own: a chat opened in the
 * Agents panel (`SlackAssistantThreads`), a link to the app pasted
 * (`SlackLinkPreviews`) or a Workflow Builder step to run
 * (`SlackWorkflowSteps`). Queued because Slack wants an answer to an event
 * within three seconds.
 */
class HandleSlackAppEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  string  $connectionType  the Slack app's morph alias (`slack_install`, `slack_app`)
     * @param  array<string, mixed>  $event
     */
    public function __construct(public string $connectionType, public string $connectionId, public array $event)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    /**
     * Whether the event is one this job handles.
     *
     * @param  array<string, mixed>  $event
     */
    public static function handles(array $event): bool
    {
        return SlackAssistantThreads::isThreadEvent($event)
            || ($event['type'] ?? null) === 'link_shared'
            || SlackWorkflowSteps::isStepEvent($event);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public static function for(SlackWorkspace&Model $connection, array $event): self
    {
        return new self($connection->getMorphClass(), (string) $connection->getKey(), $event);
    }

    public function handle(SlackAssistantThreads $threads, SlackLinkPreviews $previews, SlackWorkflowSteps $steps): void
    {
        $class = Relation::getMorphedModel($this->connectionType);
        $connection = $class === null ? null : $class::query()->find($this->connectionId);

        if (! $connection instanceof SlackWorkspace) {
            return;
        }

        match (true) {
            SlackAssistantThreads::isThreadEvent($this->event) => $threads->handle($connection, $this->event),
            SlackWorkflowSteps::isStepEvent($this->event) => $steps->start($connection, $this->event),
            ($this->event['type'] ?? null) === 'link_shared' => $previews->handle($connection, $this->event),
            default => null,
        };
    }
}
