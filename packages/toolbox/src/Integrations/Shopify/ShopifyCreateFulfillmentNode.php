<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Create Fulfillment', 'Marks everything still to ship on an order as shipped, with a tracking number, and can tell the customer.', ActionEffect::External)]
class ShopifyCreateFulfillmentNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
            'tracking_number' => Field::text('Tracking number'),
            'tracking_company' => Field::text('Carrier', null, 'UPS'),
            'tracking_url' => Field::advanced(Field::text('Tracking link')),
            'notify_customer' => Field::boolean('Email the customer', null, true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'order_id', 'order id');
        $open = collect((array) ($this->shopify($run, $config, 'GET', "/orders/{$id}/fulfillment_orders.json")['fulfillment_orders'] ?? []))
            ->filter(fn (mixed $order): bool => is_array($order) && in_array($order['status'] ?? null, ['open', 'in_progress'], true))
            ->values();

        if ($open->isEmpty()) {
            throw new RuntimeException('Shopify error: nothing is left to ship on this order.');
        }

        $tracking = array_filter(['number' => $config['tracking_number'] ?? null, 'company' => $config['tracking_company'] ?? null, 'url' => $config['tracking_url'] ?? null], fn (mixed $value): bool => filled($value));
        $fulfillment = $this->shopify($run, $config, 'POST', '/fulfillments.json', ['fulfillment' => [
            'line_items_by_fulfillment_order' => $open->map(fn (array $order): array => ['fulfillment_order_id' => $order['id']])->all(),
            'tracking_info' => $tracking !== [] ? array_map('strval', $tracking) : null,
            'notify_customer' => filter_var($config['notify_customer'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]]);

        return (array) ($fulfillment['fulfillment'] ?? []);
    }
}
