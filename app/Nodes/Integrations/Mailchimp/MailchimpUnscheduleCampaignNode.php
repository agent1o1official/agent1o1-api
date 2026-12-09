<?php

namespace App\Nodes\Integrations\Mailchimp;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Unschedule Campaign', 'Takes a scheduled campaign back to a draft.', ActionEffect::Write)]
class MailchimpUnscheduleCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);

        $this->mailchimp($run, $config, 'POST', "/campaigns/{$id}/actions/unschedule");

        return ['unscheduled' => true, 'campaign_id' => $id];
    }
}
