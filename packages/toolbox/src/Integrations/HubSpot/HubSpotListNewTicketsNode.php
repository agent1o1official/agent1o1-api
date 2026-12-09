<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Tickets', 'Lists the tickets created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: New ticket', 'Starts the flow when a ticket is created in HubSpot. Checks every few minutes.')]
class HubSpotListNewTicketsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'tickets';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
