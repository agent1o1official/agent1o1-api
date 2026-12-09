<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Companies', 'Lists the companies changed lately, most recent first (a company changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: Company changed', 'Starts the flow when a company is changed in HubSpot, or created. Checks every few minutes.')]
class HubSpotListChangedCompaniesNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'companies';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
