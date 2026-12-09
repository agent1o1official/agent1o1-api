<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Workspaces', 'Lists the workspaces and organisations the user belongs to.', ActionEffect::Read)]
class AsanaListWorkspacesNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $workspaces = $this->listAll($run, $config, '/workspaces', ['opt_fields' => 'name,is_organization'], 100);

        return ['workspaces' => array_map(fn (array $workspace): array => ['id' => $workspace['gid'] ?? null, 'name' => $workspace['name'] ?? null, 'organization' => (bool) ($workspace['is_organization'] ?? false)], $workspaces), 'count' => count($workspaces)];
    }
}
