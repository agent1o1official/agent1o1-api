<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Updated Events', 'Lists events that were changed lately: moved, renamed, or given new guests.', ActionEffect::Read)]
#[Trigger('Google Calendar: Event updated', 'Starts the flow when an event is changed: moved, renamed, or given new guests.', itemsPath: 'items')]
class GoogleCalendarListUpdatedEventsNode extends AbstractGoogleCalendarNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * An event edited this soon after it was made is the creation itself, not
     * a change to it.
     */
    private const int CREATION_GRACE_SECONDS = 15;

    /**
     * How far back a poll looks for changes since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'changed_within_minutes' => Field::integer('Changed within (minutes)', 'Only events changed this recently.', 60, 1, 43200),
            'max_results' => Field::integer('Max results', null, 50, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listEvents($run, [
            ...$config,
            'ignore_time_min' => true,
            'single_events' => false,
            'order_by' => 'updated',
            'updated_min' => now()->subMinutes((int) ($config['changed_within_minutes'] ?? 60))->toRfc3339String(),
        ]);
    }

    /**
     * Events edited after they were made, not cancelled ones and not the act
     * of creating them.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['items'] ?? []),
            fn (mixed $event): bool => is_array($event)
                && ($event['status'] ?? 'confirmed') !== 'cancelled'
                && $this->secondsEdited($event) > self::CREATION_GRACE_SECONDS,
        ));
    }

    /**
     * An event is a new item each time it changes: its id and last change.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':'.($item['updated'] ?? '') : '';
    }

    /**
     * Read the changes since the poll last ran.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'changed_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'max_results' => 250];
    }
}
