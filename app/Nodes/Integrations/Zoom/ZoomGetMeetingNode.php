<?php

namespace App\Nodes\Integrations\Zoom;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Meeting', 'Gets a meeting’s details: topic, time, length and its join link.', ActionEffect::Read)]
class ZoomGetMeetingNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', 'From Create Meeting or List Meetings.', '85012345678')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeMeeting($this->call($run, $config, 'GET', self::API_URL.'/meetings/'.$this->meetingId($config)));
    }
}
