<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tags', 'Lists the account\'s tags.', ActionEffect::Read)]
class KitListTagsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tags = $this->listAll($run, $config, '/tags', 'tags', [], 1000);

        return ['tags' => array_map(fn (array $tag): array => ['id' => $tag['id'] ?? null, 'name' => $tag['name'] ?? null, 'created_at' => $tag['created_at'] ?? null], $tags), 'count' => count($tags)];
    }
}
