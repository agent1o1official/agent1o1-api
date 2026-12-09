<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Payout', 'Reads one payout, with its status and arrival date.', ActionEffect::Read)]
class StripeGetPayoutNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payout_id' => Field::required(Field::text('Payout ID', null, 'po_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/payouts/'.$this->stripeId($config, 'payout_id', 'po', 'payout id'));
    }
}
