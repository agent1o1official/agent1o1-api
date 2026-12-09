<?php

namespace App\Nodes\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Tags', 'Lists the account\'s tags.', ActionEffect::Read)]
class KitListTagsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $tags = $this->listAll($run, $config, '/tags', 'tags', [], 1000);

        return ['tags' => array_map(fn (array $tag): array => ['id' => $tag['id'] ?? null, 'name' => $tag['name'] ?? null, 'created_at' => $tag['created_at'] ?? null], $tags), 'count' => count($tags)];
    }
}
