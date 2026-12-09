<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Organizations', 'Lists the organizations changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Pipedrive: Organization changed', 'Starts the flow when an organization is changed in Pipedrive, or added. Instant, with a check every few minutes.')]
class PipedriveListChangedOrganizationsNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'organizations';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
