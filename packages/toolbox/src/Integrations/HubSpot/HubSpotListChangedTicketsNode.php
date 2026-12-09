<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Tickets', 'Lists the tickets changed lately, most recent first (a ticket changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: Ticket changed', 'Starts the flow when a ticket is changed in HubSpot, or created. Checks every few minutes.')]
class HubSpotListChangedTicketsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'tickets';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
