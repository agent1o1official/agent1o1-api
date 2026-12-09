<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Customer', 'Reads one customer.', ActionEffect::Read)]
class StripeGetCustomerNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'stripe.customers', null, 'cus_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/customers/'.$this->stripeId($config, 'customer_id', 'cus', 'customer id'));
    }
}
