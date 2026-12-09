<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Opportunities', 'Lists the opportunities changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: Opportunity changed', 'Starts the flow when an opportunity is changed in Salesforce, or created. Checks every few minutes.')]
class SalesforceListChangedOpportunitiesNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Opportunity';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
