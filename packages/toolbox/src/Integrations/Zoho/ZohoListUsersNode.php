<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the active users, to assign records to.', ActionEffect::Read)]
class ZohoListUsersNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = array_values(array_filter((array) ($this->zoho($run, $config, 'GET', '/users', ['type' => 'ActiveUsers'])['users'] ?? []), 'is_array'));

        return ['users' => array_map(fn (array $user): array => ['id' => isset($user['id']) ? (string) $user['id'] : null, 'name' => $user['full_name'] ?? null, 'email' => $user['email'] ?? null, 'role' => data_get($user, 'role.name')], $users), 'count' => count($users)];
    }
}
