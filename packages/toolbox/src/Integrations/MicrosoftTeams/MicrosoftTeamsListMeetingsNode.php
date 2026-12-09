<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Meetings', 'Lists Teams meetings on your calendar over the coming days. As a trigger it starts the flow for each new one.', ActionEffect::Read)]
#[Trigger('Microsoft Teams: New meeting', 'Starts the flow when a Teams meeting is added to your calendar, so you can prepare a brief or tell your team.', itemsPath: 'meetings')]
class MicrosoftTeamsListMeetingsNode extends AbstractMicrosoftTeamsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'days' => Field::integer('Look ahead (days)', null, 7, 1, 60),
            'limit' => Field::integer('Most meetings', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $now = now()->utc();

        $body = $this->microsoftTeamsClient($run, $config)->get('/me/calendarView', [
            'startDateTime' => $now->format('Y-m-d\TH:i:s\Z'),
            'endDateTime' => $now->copy()->addDays(max(1, min(60, (int) ($config['days'] ?? 7))))->format('Y-m-d\TH:i:s\Z'),
            '$top' => 200,
            '$orderby' => 'start/dateTime',
            '$select' => 'id,subject,start,end,organizer,attendees,onlineMeeting,isOnlineMeeting,onlineMeetingProvider,isCancelled,webLink',
        ]);

        $meetings = collect((array) ($body['value'] ?? []))
            ->filter(fn (mixed $event): bool => (bool) ($event['isOnlineMeeting'] ?? false) && ($event['onlineMeetingProvider'] ?? '') === 'teamsForBusiness' && ! ($event['isCancelled'] ?? false))
            ->take(max(1, min(200, (int) ($config['limit'] ?? 50))))
            ->map(fn (mixed $event): array => $this->shapeMeeting((array) $event))
            ->values()
            ->all();

        return ['meetings' => $meetings, 'count' => count($meetings)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'meetings' => ['title' => 'Meetings', 'description' => 'Each: meeting_id, subject, start_time, end_time, join_url, organizer and attendees.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['meeting_id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'days' => 30, 'limit' => 200];
    }
}
