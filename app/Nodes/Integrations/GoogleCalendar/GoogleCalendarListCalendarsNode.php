<?php

namespace App\Nodes\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Calendars', 'Lists the calendars the account can see.', ActionEffect::Read)]
class GoogleCalendarListCalendarsNode extends AbstractGoogleCalendarNode
{
    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 50, 1, 250),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $response = $this->get($run, '/users/me/calendarList', $config, ['maxResults' => $config['max_results'] ?? 50]);

        return [
            'calendars' => array_map(fn (array $calendar): array => [
                'id' => $calendar['id'] ?? null,
                'name' => $calendar['summaryOverride'] ?? $calendar['summary'] ?? null,
                'primary' => (bool) ($calendar['primary'] ?? false),
                'time_zone' => $calendar['timeZone'] ?? null,
                'access_role' => $calendar['accessRole'] ?? null,
            ], (array) ($response['items'] ?? [])),
        ];
    }
}
