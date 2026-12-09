<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;

#[Node('Create Event', 'Creates an event, optionally with guests and a Google Meet link.', ActionEffect::External)]
class GoogleCalendarCreateEventNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'summary' => Field::required(Field::text('Title', null, 'Team sync')),
            'description' => Field::textarea('Description'),
            'location' => Field::text('Location', null, 'Room 4 or an address'),
            'start_at' => Field::required(Field::datetime('Starts at')),
            'end_at' => Field::required(Field::datetime('Ends at', 'For an all-day event, the day after its last day.')),
            'all_day' => Field::boolean('All-day event', 'Use only the dates of the start and end.'),
            'attendees' => Field::emails('Guests', 'They are invited by email.'),
            'add_meet' => Field::boolean('Add a Google Meet link'),
            'time_zone' => Field::advanced(Field::text('Time zone', 'Used when the times above have no offset. Defaults to the calendar\'s zone.', 'Asia/Kolkata')),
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
        $addMeet = (bool) ($config['add_meet'] ?? false);

        if ($addMeet) {
            $body['conferenceData'] = ['createRequest' => [
                'requestId' => (string) Str::uuid(),
                'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
            ]];
        }

        $query = http_build_query([
            'sendUpdates' => (string) ($config['send_updates'] ?? 'all'),
            ...($addMeet ? ['conferenceDataVersion' => 1] : []),
        ]);

        return $this->post($run, $this->eventsPath($config)."?{$query}", $config, $body);
    }
}
