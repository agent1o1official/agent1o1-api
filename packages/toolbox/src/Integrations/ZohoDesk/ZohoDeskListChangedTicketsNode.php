<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Tickets', 'Lists the tickets changed lately, newest first. As a trigger it starts the flow each time one changes. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Desk: Ticket updated', 'Starts the flow when a ticket is changed in Zoho Desk. Instant, with a check every few minutes.')]
class ZohoDeskListChangedTicketsNode extends AbstractZohoDeskTicketTriggerNode
{
    protected function stamp(): string
    {
        return 'modifiedTime';
    }
}
