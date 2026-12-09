<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Check Availability', 'Returns the busy time slots of one or more calendars in a time window.', ActionEffect::Read)]
class GoogleCalendarCheckAvailabilityNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'time_min' => Field::required(Field::datetime('From')),
            'time_max' => Field::required(Field::datetime('Until')),
            'calendar_ids' => Field::dynamic('Calendars', 'google_calendar.calendars', 'Defaults to your primary calendar. Other people\'s calendars work if they share free/busy with you.', 'primary', multiple: true, type: 'array'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $ids = array_values(array_filter((array) ($config['calendar_ids'] ?? []))) ?: ['primary'];

        $response = $this->post($run, '/freeBusy', $config, [
            'timeMin' => $config['time_min'],
            'timeMax' => $config['time_max'],
            'items' => array_map(fn (string $id): array => ['id' => $id], $ids),
        ]);

        $calendars = [];

        foreach ((array) ($response['calendars'] ?? []) as $id => $calendar) {
            $calendars[$id] = [
                'busy' => array_values((array) ($calendar['busy'] ?? [])),
                'errors' => array_values((array) ($calendar['errors'] ?? [])),
            ];
        }

        return [
            'calendars' => $calendars,
            'is_free' => collect($calendars)->every(fn (array $calendar): bool => $calendar['busy'] === [] && $calendar['errors'] === []),
        ];
    }
}
