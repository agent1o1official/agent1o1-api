<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Campaign Links', 'Lists the links of a sent campaign with how often each was clicked.', ActionEffect::Read)]
class MailchimpListCampaignClicksNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField('A sent campaign.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $urls = $this->listAll($run, $config, '/reports/'.$this->campaignId($config).'/click-details', 'urls_clicked', [], 1000);

        return ['links' => array_map(fn (array $link): array => ['url' => $link['url'] ?? null, 'total_clicks' => $link['total_clicks'] ?? 0, 'unique_clicks' => $link['unique_clicks'] ?? 0, 'click_percentage' => $link['click_percentage'] ?? null], $urls), 'count' => count($urls)];
    }
}
