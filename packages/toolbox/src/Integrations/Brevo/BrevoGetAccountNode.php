<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the Brevo account: its company, plan and credits.', ActionEffect::Read)]
class BrevoGetAccountNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = (array) $this->brevo($run, $config, 'GET', '/account');

        return [
            'email' => $account['email'] ?? null,
            'company' => data_get($account, 'companyName') ?? data_get($account, 'organization.name'),
            'first_name' => $account['firstName'] ?? null,
            'last_name' => $account['lastName'] ?? null,
            'plans' => array_values(array_map(fn (array $plan): array => ['type' => $plan['type'] ?? null, 'credits' => $plan['credits'] ?? null], array_filter((array) ($account['plan'] ?? []), 'is_array'))),
        ];
    }
}
