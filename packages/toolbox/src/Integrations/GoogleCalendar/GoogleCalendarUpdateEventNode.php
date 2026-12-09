<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Event', 'Changes an event. Fields you leave empty stay as they are.', ActionEffect::External)]
class GoogleCalendarUpdateEventNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'event_id' => Field::required(Field::dynamic('Event', 'google_calendar.events', 'Pick an upcoming event, or map an event ID.', uses: ['calendar_id'])),
            'summary' => Field::text('Title', 'Leave empty to keep it.'),
            'description' => Field::textarea('Description', 'Leave empty to keep it.'),
            'location' => Field::text('Location', 'Leave empty to keep it.'),
            'start_at' => Field::datetime('Starts at', 'Leave empty to keep the time. Set both start and end to move the event.'),
            'end_at' => Field::datetime('Ends at'),
            'all_day' => Field::boolean('All-day event', 'Use only the dates of the start and end.'),
            'attendees' => Field::emails('Guests', 'Replaces the guest list. Leave empty to keep it.'),
            'time_zone' => Field::advanced(Field::text('Time zone', 'Used when the times above have no offset.', 'Asia/Kolkata')),
            'send_updates' => Field::advanced(Field::select('Email guests', [
                'all' => 'Everyone',
                'externalOnly' => 'Guests outside your organisation',
                'none' => 'Nobody',
            ], null, 'all')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = $this->eventBody($config);

        if ($body === []) {
            throw new InvalidArgumentException('Google Calendar: choose at least one field to change.');
        }

        return $this->patch(
            $run,
            $this->eventsPath($config, (string) $config['event_id']).'?'.http_build_query(['sendUpdates' => (string) ($config['send_updates'] ?? 'all')]),
            $config,
            $body,
        );
    }
}
