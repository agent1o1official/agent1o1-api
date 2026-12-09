<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Subscription', 'Subscribes a customer to a price.', ActionEffect::External)]
class StripeCreateSubscriptionNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'stripe.customers', null, 'cus_...')),
            'price_id' => Field::required(Field::dynamic('Price', 'stripe.prices', null, 'price_...')),
            'quantity' => Field::integer('Quantity', null, 1, 1),
            'trial_days' => Field::integer('Trial days', null, null, 1, 730),
            'default_payment_method' => Field::advanced(Field::text('Payment method', null, 'pm_...')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/subscriptions', [
            'customer' => $this->stripeId($config, 'customer_id', 'cus', 'customer id'),
            'items' => [['price' => $this->stripeId($config, 'price_id', 'price', 'price id'), 'quantity' => max(1, (int) ($config['quantity'] ?? 1))]],
            'trial_period_days' => filled($config['trial_days'] ?? null) ? $this->amount($config, 'trial_days', 'The trial days') : null,
            'default_payment_method' => $this->optionalId($config, 'default_payment_method', 'pm', 'payment method id'),
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }
}
