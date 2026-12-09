<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists', 'Lists the account\'s contact lists with their sizes.', ActionEffect::Read)]
class BrevoListListsNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, '/contacts/lists', 'lists', ['sort' => 'desc'], 1000, 50);

        return ['lists' => array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'folder_id' => $list['folderId'] ?? null, 'subscribers' => $list['uniqueSubscribers'] ?? null, 'blocked' => $list['totalBlacklisted'] ?? null], $lists), 'count' => count($lists)];
    }
}
