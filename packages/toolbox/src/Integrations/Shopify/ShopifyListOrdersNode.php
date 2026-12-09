<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('List Orders', 'Lists orders, newest first, with their line items, customer and addresses. As a trigger it starts the flow once for each new order, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: New order', 'Starts the flow once for each new order in the store, with its items, customer and totals.')]
class ShopifyListOrdersNode extends AbstractShopifyTriggerNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['any' => 'Any', 'open' => 'Open', 'closed' => 'Closed', 'cancelled' => 'Cancelled'], null, 'any'),
            'financial_status' => Field::select('Payment', ['' => 'Any', 'pending' => 'Pending', 'authorized' => 'Authorized', 'partially_paid' => 'Partially paid', 'paid' => 'Paid', 'partially_refunded' => 'Partially refunded', 'refunded' => 'Refunded', 'voided' => 'Voided']),
            'fulfillment_status' => Field::select('Fulfillment', ['' => 'Any', 'unfulfilled' => 'Not fulfilled', 'partial' => 'Partly fulfilled', 'shipped' => 'Fulfilled']),
            ...$this->windowFields(),
        ];
    }

    protected function path(): string
    {
        return '/orders.json';
    }

    protected function itemsKey(): string
    {
        return 'orders';
    }

    public function webhookTopic(): ?string
    {
        return 'orders/create';
    }

    protected function filters(array $config): array
    {
        return [
            'status' => $config['status'] ?? 'any',
            'financial_status' => filled($config['financial_status'] ?? null) ? (string) $config['financial_status'] : null,
            'fulfillment_status' => filled($config['fulfillment_status'] ?? null) ? (string) $config['fulfillment_status'] : null,
        ];
    }
}
