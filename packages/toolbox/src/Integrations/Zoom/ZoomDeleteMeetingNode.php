<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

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

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->meetingId($config);
        $this->zoomClient($run, $config)->delete("/meetings/{$id}", ['cancel_meeting_reminder' => (bool) ($config['notify'] ?? true) ? 'true' : 'false']);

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
