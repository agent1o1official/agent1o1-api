<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Contacts', 'Lists the contacts created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: New contact', 'Starts the flow when a contact is created in HubSpot. Checks every few minutes.')]
class HubSpotListNewContactsNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'contacts';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
