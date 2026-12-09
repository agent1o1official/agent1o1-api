<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Meeting', 'Gets a Teams meeting’s details: when it is, its join link and who has accepted.', ActionEffect::Read)]
class MicrosoftTeamsGetMeetingNode extends AbstractMicrosoftTeamsNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', 'From Create Meeting or List Meetings.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeMeeting($this->microsoftTeamsClient($run, $config)->get('/me/events/'.$this->eventId($config)));
    }
}
