<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Deals', 'Lists the deals added lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Pipedrive: New deal', 'Starts the flow when a deal is added in Pipedrive. Instant, with a check every few minutes.')]
class PipedriveListNewDealsNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'deals';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
