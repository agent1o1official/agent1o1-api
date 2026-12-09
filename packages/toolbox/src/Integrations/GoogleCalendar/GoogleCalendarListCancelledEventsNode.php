<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Cancelled Events', 'Lists events that were cancelled or deleted lately.', ActionEffect::Read)]
#[Trigger('Google Calendar: Event cancelled', 'Starts the flow when an event is cancelled or deleted.', itemsPath: 'items')]
class GoogleCalendarListCancelledEventsNode extends AbstractGoogleCalendarNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for cancellations since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'cancelled_within_minutes' => Field::integer('Cancelled within (minutes)', 'Only events cancelled this recently.', 60, 1, 43200),
            'max_results' => Field::integer('Max results', null, 50, 1, 250),
        ];
    }

    /**
     * Cancelled events are only returned when asked for, along with everything
     * else changed in the window; the cancelled ones are picked out.
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        $events = $this->listEvents($run, [
            ...$config,
            'ignore_time_min' => true,
            'single_events' => false,
            'show_deleted' => true,
            'order_by' => 'updated',
            'updated_min' => now()->subMinutes((int) ($config['cancelled_within_minutes'] ?? 60))->toRfc3339String(),
        ]);

        return ['items' => array_values(array_filter(
            (array) ($events['items'] ?? []),
            fn (mixed $event): bool => is_array($event) && ($event['status'] ?? null) === 'cancelled',
        ))];
    }

    /**
     * An event is cancelled once; its id and the time it changed keep a
     * recurring series' cancelled instances apart.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':cancelled:'.($item['updated'] ?? '') : '';
    }

    /**
     * Read the cancellations since the poll last ran.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'cancelled_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'max_results' => 250];
    }
}
