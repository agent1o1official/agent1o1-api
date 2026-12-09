<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Meetings', 'Lists your scheduled, upcoming or live meetings.', ActionEffect::Read)]
class ZoomListMeetingsNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'which' => Field::select('Show', ['upcoming' => 'Upcoming', 'scheduled' => 'All scheduled', 'live' => 'Happening now'], null, 'upcoming'),
            'limit' => Field::integer('Most meetings', null, 30, 1, 300),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $which = in_array($config['which'] ?? 'upcoming', ['upcoming', 'scheduled', 'live'], true) ? $config['which'] ?? 'upcoming' : 'upcoming';

        $body = $this->zoomClient($run, $config)->get('/users/me/meetings', ['type' => $which, 'page_size' => max(1, min(300, (int) ($config['limit'] ?? 30)))]);
        $meetings = array_map(fn (mixed $meeting): array => $this->shapeMeeting((array) $meeting), (array) ($body['meetings'] ?? []));

        return ['meetings' => $meetings, 'count' => count($meetings)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'meetings' => ['title' => 'Meetings', 'description' => 'Each: meeting_id, topic, start_time, duration and join_url.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }
}
