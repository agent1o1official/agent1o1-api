<?php

namespace App\Nodes\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Account', 'Gets the Kit account: its name, plan and primary email.', ActionEffect::Read)]
class KitGetAccountNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $account = (array) $this->kit($run, $config, 'GET', '/account');

        return ['name' => data_get($account, 'account.name'), 'plan' => data_get($account, 'account.plan_type'), 'primary_email' => data_get($account, 'account.primary_email_address'), 'user_email' => data_get($account, 'user.email')];
    }
}
