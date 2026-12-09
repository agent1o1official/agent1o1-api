<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Balance', 'Reads the account balance: what is available to pay out and what is still pending, per currency.', ActionEffect::Read)]
class StripeGetBalanceNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $balance = $this->stripe($run, $config, 'GET', '/balance');

        return ['available' => $balance['available'] ?? [], 'pending' => $balance['pending'] ?? [], 'livemode' => $balance['livemode'] ?? null];
    }
}
