<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Activities', 'Lists the activities changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Pipedrive: Activity changed', 'Starts the flow when an activity is changed in Pipedrive, or added. Instant, with a check every few minutes.')]
class PipedriveListChangedActivitiesNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'activities';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
