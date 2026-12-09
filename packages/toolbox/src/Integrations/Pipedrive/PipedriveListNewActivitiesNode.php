<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Activities', 'Lists the activities added lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Pipedrive: New activity', 'Starts the flow when an activity is added in Pipedrive. Instant, with a check every few minutes.')]
class PipedriveListNewActivitiesNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'activities';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
