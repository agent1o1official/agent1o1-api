<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Campaigns', 'Lists the recent campaigns, newest first, optionally of one status.', ActionEffect::Read)]
class ZohoCampaignsListCampaignsNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::advanced(Field::select('Status', ['sent' => 'Sent', 'draft' => 'Draft', 'scheduled' => 'Scheduled'])),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $campaigns = $this->listAll($run, $config, 'recentcampaigns', 'recent_campaigns', [], $this->limit($config, 50));
        $status = in_array($config['status'] ?? null, ['sent', 'draft', 'scheduled'], true) ? $config['status'] : null;

        if ($status !== null) {
            $campaigns = array_values(array_filter($campaigns, fn (array $campaign): bool => strtolower((string) ($campaign['campaign_status'] ?? '')) === $status));
        }

        return ['campaigns' => array_map($this->shapeCampaign(...), $campaigns), 'count' => count($campaigns)];
    }
}
