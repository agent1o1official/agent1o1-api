<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Event', 'Deletes an event from a calendar.', ActionEffect::Destructive)]
class GoogleCalendarDeleteEventNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'event_id' => Field::required(Field::dynamic('Event', 'google_calendar.events', 'Pick an upcoming event, or map an event ID.', uses: ['calendar_id'])),
            'send_updates' => Field::advanced(Field::select('Tell guests', [
                'all' => 'Everyone',
                'externalOnly' => 'Guests outside your organisation',
                'none' => 'Nobody',
            ], null, 'none')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $calendarId = $config['calendar_id'] ?? 'primary';

        return $this->delete(
            $run,
            '/calendars/'.rawurlencode($calendarId).'/events/'.rawurlencode($config['event_id']),
            $config,
            ['sendUpdates' => (string) ($config['send_updates'] ?? 'none')],
        );
    }
}
