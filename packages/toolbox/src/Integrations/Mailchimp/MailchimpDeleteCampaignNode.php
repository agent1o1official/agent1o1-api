<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Campaign', 'Deletes a campaign (a sent one keeps its reports in Mailchimp only until deleted).', ActionEffect::Destructive)]
class MailchimpDeleteCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);

        $this->mailchimp($run, $config, 'DELETE', "/campaigns/{$id}");

        return ['deleted' => true, 'campaign_id' => $id];
    }
}
