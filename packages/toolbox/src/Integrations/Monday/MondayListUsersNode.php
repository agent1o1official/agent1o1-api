<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people in the account, to assign items to.', ActionEffect::Read)]
class MondayListUsersNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = array_values(array_filter((array) ($this->monday($run, $config, 'query ($limit: Int) { users(limit: $limit, kind: non_guests) { id name email title } }', ['limit' => $this->limit($config, 100, 500)])['users'] ?? []), 'is_array'));

        return ['users' => array_map(fn (array $user): array => ['id' => isset($user['id']) ? (string) $user['id'] : null, 'name' => $user['name'] ?? null, 'email' => $user['email'] ?? null, 'title' => $user['title'] ?? null], $users), 'count' => count($users)];
    }
}
