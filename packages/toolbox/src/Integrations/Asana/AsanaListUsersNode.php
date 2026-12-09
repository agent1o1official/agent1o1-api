<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people in a workspace.', ActionEffect::Read)]
class AsanaListUsersNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = $this->listAll($run, $config, '/users', ['workspace' => $this->workspace($run, $config), 'opt_fields' => 'name,email'], $this->limit($config, 100));

        return ['users' => array_map(fn (array $user): array => ['id' => $user['gid'] ?? null, 'name' => $user['name'] ?? null, 'email' => $user['email'] ?? null], $users), 'count' => count($users)];
    }
}
