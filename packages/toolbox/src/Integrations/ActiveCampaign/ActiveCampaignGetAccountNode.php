<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Current User', 'Gets the user the API key belongs to.', ActionEffect::Read)]
class ActiveCampaignGetAccountNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $user = (array) data_get((array) $this->ac($run, $config, 'GET', '/users/me'), 'user', []);

        return ['id' => isset($user['id']) ? (int) $user['id'] : null, 'email' => $user['email'] ?? null, 'first_name' => $user['firstName'] ?? null, 'last_name' => $user['lastName'] ?? null, 'username' => $user['username'] ?? null];
    }
}
