<?php

namespace App\Nodes\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Lists', 'Lists the account\'s lists.', ActionEffect::Read)]
class ActiveCampaignListListsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, '/lists', 'lists', [], 1000);

        return ['lists' => array_map(fn (array $list): array => ['id' => (int) $list['id'], 'name' => $list['name'] ?? null, 'string_id' => $list['stringid'] ?? null, 'created_at' => $this->iso($list['cdate'] ?? null)], $lists), 'count' => count($lists)];
    }
}
