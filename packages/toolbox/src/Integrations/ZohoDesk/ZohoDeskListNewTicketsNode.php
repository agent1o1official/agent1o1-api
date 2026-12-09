<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Tickets', 'Lists the tickets opened lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Desk: New ticket', 'Starts the flow when a ticket is opened in Zoho Desk. Instant, with a check every few minutes.')]
class ZohoDeskListNewTicketsNode extends AbstractZohoDeskTicketTriggerNode
{
    protected function stamp(): string
    {
        return 'createdTime';
    }
}
