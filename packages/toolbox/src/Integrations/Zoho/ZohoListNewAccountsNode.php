<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Accounts', 'Lists the accounts created lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho CRM: New account', 'Starts the flow when an account is created in Zoho CRM. Instant, with a check every few minutes.')]
class ZohoListNewAccountsNode extends AbstractZohoRecordTriggerNode
{
    protected function module(): string
    {
        return 'Accounts';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
