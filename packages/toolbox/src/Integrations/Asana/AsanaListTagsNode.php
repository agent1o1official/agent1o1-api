<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tags', 'Lists the tags of a workspace.', ActionEffect::Read)]
class AsanaListTagsNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tags = $this->listAll($run, $config, '/tags', ['workspace' => $this->workspace($run, $config), 'opt_fields' => 'name,color'], 500);

        return ['tags' => array_map(fn (array $tag): array => ['id' => $tag['gid'] ?? null, 'name' => $tag['name'] ?? null, 'color' => $tag['color'] ?? null], $tags), 'count' => count($tags)];
    }
}
