<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Leads', 'Lists the leads created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: New lead', 'Starts the flow when a lead is created in Salesforce. Checks every few minutes.')]
class SalesforceListNewLeadsNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Lead';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
