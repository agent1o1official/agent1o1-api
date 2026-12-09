<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Events', 'Lists calendar events between two times (the next 7 days by default).', ActionEffect::Read)]
class OutlookListEventsNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'time_min' => Field::datetime('From', 'Defaults to now.'),
            'time_max' => Field::datetime('Until', 'Defaults to 7 days after From.'),
            'max_results' => Field::integer('Max results', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $from = now()->parse((string) ($config['time_min'] ?? now()->toIso8601String()))->utc();
        $until = filled($config['time_max'] ?? null) ? now()->parse((string) $config['time_max'])->utc() : $from->copy()->addDays(7);

        return $this->get($run, '/me/calendarView', $config, [
            'startDateTime' => $from->toIso8601String(),
            'endDateTime' => $until->toIso8601String(),
            '$orderby' => 'start/dateTime',
            '$top' => min((int) ($config['max_results'] ?? 25), 100),
            '$select' => 'id,subject,bodyPreview,start,end,attendees,organizer,webLink,isCancelled,isOnlineMeeting,onlineMeeting,location',
        ]);
    }
}
