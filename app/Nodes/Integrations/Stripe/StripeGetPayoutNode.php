<?php

namespace App\Nodes\Integrations\Stripe;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Payout', 'Reads one payout, with its status and arrival date.', ActionEffect::Read)]
class StripeGetPayoutNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payout_id' => Field::required(Field::text('Payout ID', null, 'po_...')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/payouts/'.$this->stripeId($config, 'payout_id', 'po', 'payout id'));
    }
}
