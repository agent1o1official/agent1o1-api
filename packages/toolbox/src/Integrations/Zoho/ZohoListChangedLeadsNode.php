<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Leads', 'Lists the leads changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho CRM: Lead changed', 'Starts the flow when a lead is changed in Zoho CRM, or created. Instant, with a check every few minutes.')]
class ZohoListChangedLeadsNode extends AbstractZohoRecordTriggerNode
{
    protected function module(): string
    {
        return 'Leads';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
