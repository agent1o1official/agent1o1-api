<?php

namespace App\Nodes\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Balance', 'Reads the account balance: what is available to pay out and what is still pending, per currency.', ActionEffect::Read)]
class StripeGetBalanceNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $balance = $this->stripe($run, $config, 'GET', '/balance');

        return ['available' => $balance['available'] ?? [], 'pending' => $balance['pending'] ?? [], 'livemode' => $balance['livemode'] ?? null];
    }
}
