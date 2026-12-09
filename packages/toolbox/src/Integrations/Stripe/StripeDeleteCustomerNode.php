<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Customer', 'Deletes a customer and cancels their subscriptions. This can\'t be undone.', ActionEffect::Destructive)]
class StripeDeleteCustomerNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'stripe.customers', null, 'cus_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $customer = $this->stripeId($config, 'customer_id', 'cus', 'customer id');
        $result = $this->stripe($run, $config, 'DELETE', "/customers/{$customer}");

        return ['deleted' => (bool) ($result['deleted'] ?? false), 'customer_id' => $customer];
    }
}
