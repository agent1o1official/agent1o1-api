<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Customer Replies', 'Lists the tickets whose customer wrote back lately, newest first. As a trigger it starts the flow for each reply. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Desk: Customer replied', 'Starts the flow when a customer writes back on a ticket in Zoho Desk. Instant, with a check every few minutes.')]
class ZohoDeskListCustomerRepliesNode extends AbstractZohoDeskTicketTriggerNode
{
    protected function stamp(): string
    {
        return 'customerResponseTime';
    }
}
