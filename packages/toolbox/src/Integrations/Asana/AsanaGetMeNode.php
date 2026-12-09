<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected Asana user and their workspaces. Checks the connection works.', ActionEffect::Read)]
class AsanaGetMeNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = (array) $this->asana($run, $config, 'GET', '/users/me', ['opt_fields' => 'name,email,workspaces.name'])['data'];

        return ['id' => $me['gid'] ?? null, 'name' => $me['name'] ?? null, 'email' => $me['email'] ?? null, 'workspaces' => array_values(array_map(fn (array $workspace): array => ['id' => $workspace['gid'] ?? null, 'name' => $workspace['name'] ?? null], array_filter((array) ($me['workspaces'] ?? []), 'is_array')))];
    }
}
