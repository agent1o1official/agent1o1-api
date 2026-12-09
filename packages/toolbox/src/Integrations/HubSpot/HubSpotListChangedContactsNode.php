<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Contacts', 'Lists the contacts changed lately, most recent first (a contact changed twice appears as two events). As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: Contact changed', 'Starts the flow when a contact is changed in HubSpot, or created. Checks every few minutes.')]
class HubSpotListChangedContactsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'contacts';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
