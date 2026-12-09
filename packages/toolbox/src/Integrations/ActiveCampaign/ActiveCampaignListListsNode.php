<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists', 'Lists the account\'s lists.', ActionEffect::Read)]
class ActiveCampaignListListsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, '/lists', 'lists', [], 1000);

        return ['lists' => array_map(fn (array $list): array => ['id' => (int) $list['id'], 'name' => $list['name'] ?? null, 'string_id' => $list['stringid'] ?? null, 'created_at' => $this->iso($list['cdate'] ?? null)], $lists), 'count' => count($lists)];
    }
}
