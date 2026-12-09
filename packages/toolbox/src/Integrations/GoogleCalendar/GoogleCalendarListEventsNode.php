<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Carbon\CarbonImmutable;

#[Node('List Events', 'Lists upcoming events on a calendar.', ActionEffect::Read)]
#[Trigger('Google Calendar: New event', 'Starts the flow when a new event is added to the calendar.', itemsPath: 'items')]
class GoogleCalendarListEventsNode extends AbstractGoogleCalendarNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for events made since it last ran. Longer than
     * any gap between polls, and an event already seen is never run twice.
     */
    private const int NEW_EVENT_WINDOW_HOURS = 6;

    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'time_min' => Field::datetime('From', 'Only events ending after this time. Defaults to now.'),
            'max_results' => Field::integer('Max results', null, 10, 1, 2500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listEvents($run, $config);
    }

    /**
     * Read the events changed lately instead of the next ones by start time:
     * an event created for next year is on the far end of the start-time list
     * and would never be seen, but it was changed just now.
     */
    public function triggerReadConfig(array $config): array
    {
        return [
            ...$config,
            'ignore_time_min' => true,
            'single_events' => false,
            'order_by' => 'updated',
            'updated_min' => now()->subHours(self::NEW_EVENT_WINDOW_HOURS)->toRfc3339String(),
            'max_results' => 250,
        ];
    }

    /**
     * Events made within the window: one changed lately but made long ago is
     * not new. An event without a creation time is taken as new.
     */
    public function triggerItems(array $output, array $config): array
    {
        $since = now()->subHours(self::NEW_EVENT_WINDOW_HOURS);

        return array_values(array_filter(
            (array) ($output['items'] ?? []),
            fn (mixed $event): bool => is_array($event)
                && ($event['status'] ?? 'confirmed') !== 'cancelled'
                && (! isset($event['created']) || CarbonImmutable::parse((string) $event['created'])->gte($since)),
        ));
    }
}
