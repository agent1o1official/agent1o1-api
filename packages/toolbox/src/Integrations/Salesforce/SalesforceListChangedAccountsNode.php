<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Accounts', 'Lists the accounts changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: Account changed', 'Starts the flow when an account is changed in Salesforce, or created. Checks every few minutes.')]
class SalesforceListChangedAccountsNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Account';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
