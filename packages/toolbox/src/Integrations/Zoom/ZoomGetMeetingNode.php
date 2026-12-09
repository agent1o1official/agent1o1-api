<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Meeting', 'Gets a meeting’s details: topic, time, length and its join link.', ActionEffect::Read)]
class ZoomGetMeetingNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', 'From Create Meeting or List Meetings.', '85012345678')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeMeeting($this->zoomClient($run, $config)->get('/meetings/'.$this->meetingId($config)));
    }
}
