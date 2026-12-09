<?php

namespace App\Nodes\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Users', 'Lists the people in the Pipedrive account, to assign records to.', ActionEffect::Read)]
class PipedriveListUsersNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $found = (array) ($this->pipedrive($run, $config, 'GET', '/users')['data'] ?? []);
        $users = array_values(array_filter($found, 'is_array'));

        return ['users' => array_map(fn (array $user): array => ['id' => $user['id'] ?? null, 'name' => $user['name'] ?? null, 'email' => $user['email'] ?? null, 'active' => (bool) ($user['active_flag'] ?? false)], $users), 'count' => count($users)];
    }
}
