<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Accounts', 'Lists the accounts created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: New account', 'Starts the flow when an account is created in Salesforce. Checks every few minutes.')]
class SalesforceListNewAccountsNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Account';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
