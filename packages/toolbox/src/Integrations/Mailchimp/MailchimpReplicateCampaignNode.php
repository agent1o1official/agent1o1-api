<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Duplicate Campaign', 'Makes a draft copy of a campaign.', ActionEffect::Write)]
class MailchimpReplicateCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeCampaign((array) $this->mailchimp($run, $config, 'POST', '/campaigns/'.$this->campaignId($config).'/actions/replicate'));
    }
}
