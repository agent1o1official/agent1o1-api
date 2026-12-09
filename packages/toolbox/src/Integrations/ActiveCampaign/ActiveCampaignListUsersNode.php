<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the account\'s users (deal owners).', ActionEffect::Read)]
class ActiveCampaignListUsersNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $users = $this->listAll($run, $config, '/users', 'users', [], 1000);

        return ['users' => array_map(fn (array $user): array => ['id' => (int) $user['id'], 'email' => $user['email'] ?? null, 'first_name' => $user['firstName'] ?? null, 'last_name' => $user['lastName'] ?? null], $users), 'count' => count($users)];
    }
}
