<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unschedule Campaign', 'Takes a scheduled campaign back to a draft.', ActionEffect::Write)]
class MailchimpUnscheduleCampaignNode extends AbstractMailchimpNode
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

        $this->mailchimp($run, $config, 'POST', "/campaigns/{$id}/actions/unschedule");

        return ['unscheduled' => true, 'campaign_id' => $id];
    }
}
