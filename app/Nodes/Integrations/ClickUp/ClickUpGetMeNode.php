<?php

namespace App\Nodes\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Me', 'Reads the connected ClickUp user. Checks the connection works.', ActionEffect::Read)]
class ClickUpGetMeNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $user = (array) ($this->clickup($run, $config, 'GET', '/user')['user'] ?? []);

        return ['id' => $user['id'] ?? null, 'name' => $user['username'] ?? null, 'email' => $user['email'] ?? null];
    }
}
