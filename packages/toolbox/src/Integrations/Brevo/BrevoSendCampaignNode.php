<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Campaign Now', 'Sends a draft campaign to its lists now. This emails real people and can\'t be undone.', ActionEffect::External)]
class BrevoSendCampaignNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required(Field::dynamic('Campaign', 'brevo.campaigns', 'A draft campaign.', 'March news', type: 'integer')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'campaign_id', 'The campaign');

        $this->brevo($run, $config, 'POST', "/emailCampaigns/{$id}/sendNow");

        return ['sent' => true, 'campaign_id' => $id];
    }
}
