<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people in the organization.', ActionEffect::Read)]
class ZohoCliqListUsersNode extends AbstractZohoCliqNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = (array) ($this->cliq($run, $config, 'GET', '/users', ['limit' => $this->limit($config, 50)])['users'] ?? []);

        return ['users' => array_map(fn (array $user): array => ['id' => isset($user['id']) ? (string) $user['id'] : null, 'name' => $user['name'] ?? trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')) ?: null, 'email' => $user['email_id'] ?? $user['email'] ?? null, 'status' => $user['status'] ?? null], array_values(array_filter($users, 'is_array'))), 'count' => count($users)];
    }
}
