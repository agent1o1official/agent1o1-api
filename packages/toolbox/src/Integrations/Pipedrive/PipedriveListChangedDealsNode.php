<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Deals', 'Lists the deals changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Pipedrive: Deal changed', 'Starts the flow when a deal is changed in Pipedrive, or added. Instant, with a check every few minutes.')]
class PipedriveListChangedDealsNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'deals';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
