<?php

namespace App\Nodes\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Send Campaign Now', 'Sends a draft campaign to its lists now. This emails real people and can\'t be undone.', ActionEffect::External)]
class BrevoSendCampaignNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required(Field::dynamic('Campaign', 'brevo.campaigns', 'A draft campaign.', 'March news', type: 'integer')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'campaign_id', 'The campaign');

        $this->brevo($run, $config, 'POST', "/emailCampaigns/{$id}/sendNow");

        return ['sent' => true, 'campaign_id' => $id];
    }
}
