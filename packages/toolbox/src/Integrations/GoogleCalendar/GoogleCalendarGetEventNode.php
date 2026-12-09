<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Event', 'Reads one event: its time, guests, location and Meet link.', ActionEffect::Read)]
class GoogleCalendarGetEventNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'event_id' => Field::required(Field::dynamic('Event', 'google_calendar.events', 'Pick an upcoming event, or map an event ID.', uses: ['calendar_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, $this->eventsPath($config, (string) $config['event_id']), $config);
    }
}
