<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Customer', 'Changes the fields you fill in on a customer and leaves the rest as they are.', ActionEffect::Write)]
class StripeUpdateCustomerNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'stripe.customers', null, 'cus_...')),
            'email' => Field::text('Email'),
            'name' => Field::text('Name'),
            'phone' => Field::advanced(Field::text('Phone')),
            'description' => Field::advanced(Field::text('Description')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/customers/'.$this->stripeId($config, 'customer_id', 'cus', 'customer id'), [
            ...$this->filled($config, ['email', 'name', 'phone', 'description']),
            'metadata' => $this->metadata($config),
        ]);
    }
}
