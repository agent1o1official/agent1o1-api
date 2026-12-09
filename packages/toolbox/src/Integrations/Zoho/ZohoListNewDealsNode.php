<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Deals', 'Lists the deals created lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho CRM: New deal', 'Starts the flow when a deal is created in Zoho CRM. Instant, with a check every few minutes.')]
class ZohoListNewDealsNode extends AbstractZohoRecordTriggerNode
{
    protected function module(): string
    {
        return 'Deals';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
