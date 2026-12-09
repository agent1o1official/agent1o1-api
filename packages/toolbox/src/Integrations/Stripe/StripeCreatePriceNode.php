<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Price', 'Creates a one-time or recurring price for a product.', ActionEffect::Write)]
class StripeCreatePriceNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'product_id' => Field::required(Field::dynamic('Product', 'stripe.products', null, 'prod_...')),
            'unit_amount' => Field::required(Field::integer('Amount', 'In the smallest unit of the currency: 1999 is 19.99 USD.', null, 1)),
            'currency' => Field::required(Field::text('Currency', null, 'usd')),
            'interval' => Field::select('Repeats', ['' => 'Never (one-time)', 'day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'year' => 'Yearly']),
            'nickname' => Field::advanced(Field::text('Nickname')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $interval = (string) ($config['interval'] ?? '');

        return $this->stripe($run, $config, 'POST', '/prices', [
            'product' => $this->stripeId($config, 'product_id', 'prod', 'product id'),
            'unit_amount' => $this->amount($config, 'unit_amount', 'The amount'),
            'currency' => $this->currency($config),
            'recurring' => $interval !== '' ? ['interval' => $interval] : null,
            ...$this->filled($config, ['nickname']),
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }
}
