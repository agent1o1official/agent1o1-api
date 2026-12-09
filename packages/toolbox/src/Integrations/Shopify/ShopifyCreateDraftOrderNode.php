<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Draft Order', 'Creates a draft order (a quote or invoice) that can be sent to the customer to pay.', ActionEffect::Write)]
class ShopifyCreateDraftOrderNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'line_items' => Field::required(Field::json('Line items', 'A list of {"variant_id": 123, "quantity": 1}, or {"title": "Custom", "price": "9.99", "quantity": 1}.', 'array')),
            'customer_id' => Field::dynamic('Customer', 'shopify.customers', null, '207119551'),
            'email' => Field::text('Email', 'For a draft without a customer.'),
            'note' => Field::advanced(Field::text('Note')),
            'tags' => Field::advanced(Field::list('Tags')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $customer = $this->optionalShopifyId($config, 'customer_id', 'customer id');

        return (array) ($this->shopify($run, $config, 'POST', '/draft_orders.json', ['draft_order' => [
            'line_items' => $this->lineItems($config),
            'customer' => $customer !== null ? ['id' => (int) $customer] : null,
            'email' => $customer === null && filled($config['email'] ?? null) ? trim((string) $config['email']) : null,
            ...$this->filled($config, ['note']),
            'tags' => $this->tags($config),
        ]])['draft_order'] ?? []);
    }
}
