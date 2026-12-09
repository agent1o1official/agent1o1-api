<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Checkout Session', 'Makes a Stripe Checkout page for a payment or subscription and returns its link.', ActionEffect::Write)]
class StripeCreateCheckoutSessionNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'mode' => Field::select('Mode', ['payment' => 'One-time payment', 'subscription' => 'Subscription'], null, 'payment'),
            'line_items' => Field::required(Field::json('Line items', 'A list of {"price": "price_...", "quantity": 1}.', 'array')),
            'success_url' => Field::required(Field::text('Success link', 'Where the customer goes after paying.', 'https://example.com/thanks')),
            'cancel_url' => Field::text('Cancel link', null, 'https://example.com/cart'),
            'customer_id' => Field::dynamic('Customer', 'stripe.customers', null, 'cus_...'),
            'customer_email' => Field::text('Customer email', 'Fills in the email when there is no customer.'),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $mode = (string) ($config['mode'] ?? 'payment');

        if (! in_array($mode, ['payment', 'subscription'], true)) {
            throw new InvalidArgumentException('The mode is payment or subscription.');
        }

        return $this->stripe($run, $config, 'POST', '/checkout/sessions', [
            'mode' => $mode,
            'line_items' => $this->lineItems($config),
            'success_url' => $this->requiredString($config, 'success_url', 'The success link'),
            ...$this->filled($config, ['cancel_url']),
            'customer' => $this->optionalId($config, 'customer_id', 'cus', 'customer id'),
            'customer_email' => blank($config['customer_id'] ?? null) ? (filled($config['customer_email'] ?? null) ? (string) $config['customer_email'] : null) : null,
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<array{price: string, quantity: int}>
     */
    private function lineItems(array $config): array
    {
        $items = $this->decoded($config['line_items'] ?? null, 'The line items') ?? [];
        $lines = [];

        foreach (array_values(array_filter($items, 'is_array')) as $item) {
            $lines[] = ['price' => $this->stripeId($item, 'price', 'price', 'price id'), 'quantity' => max(1, (int) ($item['quantity'] ?? 1))];
        }

        return $lines !== [] ? $lines : throw new InvalidArgumentException('Add at least one line item with a price.');
    }
}
