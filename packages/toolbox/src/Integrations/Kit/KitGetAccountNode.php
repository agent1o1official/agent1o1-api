<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the Kit account: its name, plan and primary email.', ActionEffect::Read)]
class KitGetAccountNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = (array) $this->kit($run, $config, 'GET', '/account');

        return ['name' => data_get($account, 'account.name'), 'plan' => data_get($account, 'account.plan_type'), 'primary_email' => data_get($account, 'account.primary_email_address'), 'user_email' => data_get($account, 'user.email')];
    }
}
