<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Deals', 'Lists the deals changed lately, most recent first (a deal changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: Deal changed', 'Starts the flow when a deal is changed in HubSpot, or created. Checks every few minutes.')]
class HubSpotListChangedDealsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'deals';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
