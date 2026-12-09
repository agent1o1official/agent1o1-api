<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Workspaces', 'Lists the workspaces the user can see.', ActionEffect::Read)]
class MondayListWorkspacesNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $workspaces = array_values(array_filter((array) ($this->monday($run, $config, '{ workspaces(limit: 100) { id name kind } }')['workspaces'] ?? []), 'is_array'));

        return ['workspaces' => array_map(fn (array $workspace): array => ['id' => isset($workspace['id']) ? (string) $workspace['id'] : null, 'name' => $workspace['name'] ?? null, 'kind' => $workspace['kind'] ?? null], $workspaces), 'count' => count($workspaces)];
    }
}
