<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Quick Add Event', 'Creates an event from a sentence, such as "Lunch with Ada tomorrow at noon".', ActionEffect::Write)]
class GoogleCalendarQuickAddEventNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'calendar_id' => Field::dynamic('Calendar', 'google_calendar.calendars', 'Defaults to your primary calendar.', 'primary'),
            'text' => Field::required(Field::textarea('Event text', 'Google works out the title, date and time from it.', 'Dentist next Tuesday 3pm')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, $this->eventsPath($config).'/quickAdd?'.http_build_query(['text' => (string) $config['text']]), $config);
    }
}
