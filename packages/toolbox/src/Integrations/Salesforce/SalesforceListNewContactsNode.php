<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Contacts', 'Lists the contacts created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: New contact', 'Starts the flow when a contact is created in Salesforce. Checks every few minutes.')]
class SalesforceListNewContactsNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Contact';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
