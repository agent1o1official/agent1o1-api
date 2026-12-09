<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Charge', 'Reads one charge.', ActionEffect::Read)]
class StripeGetChargeNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'charge_id' => Field::required(Field::text('Charge ID', null, 'ch_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/charges/'.$this->stripeId($config, 'charge_id', 'ch', 'charge id'));
    }
}
