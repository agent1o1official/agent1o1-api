<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Payment Link', 'Makes a link that can be shared to take payment for one or more prices.', ActionEffect::Write)]
class StripeCreatePaymentLinkNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'line_items' => Field::required(Field::json('Line items', 'A list of {"price": "price_...", "quantity": 1}.', 'array')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/payment_links', [
            'line_items' => $this->lineItems($config),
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
