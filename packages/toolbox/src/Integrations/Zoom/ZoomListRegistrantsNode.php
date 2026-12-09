<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Registrants', 'Lists who has registered for a meeting, by whether they are approved, pending or denied.', ActionEffect::Read)]
class ZoomListRegistrantsNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', null, '85012345678')),
            'status' => Field::select('Status', ['approved' => 'Approved', 'pending' => 'Waiting for approval', 'denied' => 'Denied'], null, 'approved'),
            'limit' => Field::integer('Most people', null, 100, 1, 300),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = in_array($config['status'] ?? 'approved', ['approved', 'pending', 'denied'], true) ? $config['status'] ?? 'approved' : 'approved';

        $body = $this->zoomClient($run, $config)->get('/meetings/'.$this->meetingId($config).'/registrants', ['status' => $status, 'page_size' => max(1, min(300, (int) ($config['limit'] ?? 100)))]);

        $people = array_map(fn (mixed $person): array => [
            'registrant_id' => $person['id'] ?? null,
            'email' => $person['email'] ?? null,
            'first_name' => $person['first_name'] ?? null,
            'last_name' => $person['last_name'] ?? null,
            'company' => $person['org'] ?? null,
            'status' => $person['status'] ?? $status,
            'registered_at' => $person['create_time'] ?? null,
            'join_url' => $person['join_url'] ?? null,
        ], (array) ($body['registrants'] ?? []));

        return ['registrants' => $people, 'count' => count($people)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'registrants' => ['title' => 'Registrants', 'description' => 'Each: registrant_id, email, first_name, last_name, company, status, registered_at and join_url.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }
}
