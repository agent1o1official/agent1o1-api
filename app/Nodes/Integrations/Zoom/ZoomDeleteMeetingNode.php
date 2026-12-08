<?php

namespace App\Nodes\Integrations\Zoom;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Meeting', 'Deletes a meeting, and can tell registered attendees it was cancelled.', ActionEffect::Destructive)]
class ZoomDeleteMeetingNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', null, '85012345678')),
            'notify' => Field::boolean('Tell registered attendees', 'Sends them a cancellation email.', true),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->meetingId($config);
        $this->call($run, $config, 'DELETE', self::API_URL."/meetings/{$id}", query: ['cancel_meeting_reminder' => (bool) ($config['notify'] ?? true) ? 'true' : 'false']);

        return ['meeting_id' => $id, 'deleted' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'meeting_id' => ['title' => 'Meeting ID', 'description' => 'The meeting deleted.'],
                'deleted' => ['title' => 'Deleted', 'description' => 'True when it was deleted.'],
            ],
        ];
    }
}
