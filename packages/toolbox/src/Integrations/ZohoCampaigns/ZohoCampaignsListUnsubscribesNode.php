<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Unsubscribes', 'Lists the people who unsubscribed from a mailing list, newest first. As a trigger it starts the flow for each new one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Campaigns: Unsubscribed', 'Starts the flow when someone unsubscribes from a mailing list in Zoho Campaigns. Checked every few minutes.')]
class ZohoCampaignsListUnsubscribesNode extends AbstractZohoCampaignsSubscriberTriggerNode
{
    protected function status(): string
    {
        return 'unsub';
    }
}
