<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Contacts', 'Lists the contacts changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho CRM: Contact changed', 'Starts the flow when a contact is changed in Zoho CRM, or created. Instant, with a check every few minutes.')]
class ZohoListChangedContactsNode extends AbstractZohoRecordTriggerNode
{
    protected function module(): string
    {
        return 'Contacts';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
