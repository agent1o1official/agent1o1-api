<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Deals', 'Lists the deals created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: New deal', 'Starts the flow when a deal is created in HubSpot. Checks every few minutes.')]
class HubSpotListNewDealsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'deals';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
