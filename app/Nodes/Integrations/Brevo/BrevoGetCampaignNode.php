<?php

namespace App\Nodes\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Campaign', 'Gets one email campaign with its statistics.', ActionEffect::Read)]
class BrevoGetCampaignNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required(Field::dynamic('Campaign', 'brevo.campaigns', 'Pick a campaign.', 'March news', type: 'integer')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeCampaign((array) $this->brevo($run, $config, 'GET', '/emailCampaigns/'.$this->numericId($config, 'campaign_id', 'The campaign'), query: ['statistics' => 'globalStats']));
    }
}
