<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Contacts', 'Lists the contacts created lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho CRM: New contact', 'Starts the flow when a contact is created in Zoho CRM. Instant, with a check every few minutes.')]
class ZohoListNewContactsNode extends AbstractZohoRecordTriggerNode
{
    protected function module(): string
    {
        return 'Contacts';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
