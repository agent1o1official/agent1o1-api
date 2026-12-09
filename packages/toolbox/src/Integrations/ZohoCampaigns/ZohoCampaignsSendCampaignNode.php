<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Campaign', 'Sends a campaign that is ready (a draft with its content and list set up in Zoho Campaigns).', ActionEffect::External)]
class ZohoCampaignsSendCampaignNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'campaign_key' => Field::required(Field::text('Campaign key', 'From List Campaigns, or the campaign address.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $key = $this->key($config, 'campaign_key', 'The campaign');

        $this->campaigns($run, $config, 'POST', 'sendcampaign', ['campaignkey' => $key]);

        return ['sent' => true, 'campaign_key' => $key];
    }
}
