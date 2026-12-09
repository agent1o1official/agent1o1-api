<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Subscribers', 'Lists the newest subscribers of a mailing list. As a trigger it starts the flow for each new one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Campaigns: New subscriber', 'Starts the flow when someone subscribes to a mailing list in Zoho Campaigns. Checked every few minutes.')]
class ZohoCampaignsListNewSubscribersNode extends AbstractZohoCampaignsSubscriberTriggerNode
{
    protected function status(): string
    {
        return 'active';
    }
}
