<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people in the portal, and checks the connection works.', ActionEffect::Read)]
class ZohoProjectsListUsersNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = $this->listAll($run, $config, '/users', 'users', [], 200);

        return ['users' => array_map(fn (array $user): array => ['id' => isset($user['id']) ? (string) $user['id'] : null, 'name' => $user['name'] ?? null, 'email' => $user['email'] ?? null, 'role' => data_get($user, 'role.name') ?? ($user['role'] ?? null), 'active' => ($user['status'] ?? 'active') !== 'inactive'], $users), 'count' => count($users)];
    }
}
