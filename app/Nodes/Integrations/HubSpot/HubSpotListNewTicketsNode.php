<?php

namespace App\Nodes\Integrations\HubSpot;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Attributes\Trigger;
use App\Enums\Agents\ActionEffect;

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
