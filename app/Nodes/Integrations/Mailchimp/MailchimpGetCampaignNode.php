<?php

namespace App\Nodes\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Campaign', 'Gets one campaign: its subject, audience, status and send time.', ActionEffect::Read)]
class MailchimpGetCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeCampaign((array) $this->mailchimp($run, $config, 'GET', '/campaigns/'.$this->campaignId($config)));
    }
}
