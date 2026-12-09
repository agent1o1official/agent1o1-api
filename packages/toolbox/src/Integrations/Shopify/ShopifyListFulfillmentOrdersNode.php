<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Fulfillment Orders', 'Lists what has to be shipped for an order, by location, with the items and their status.', ActionEffect::Read)]
class ShopifyListFulfillmentOrdersNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $orders = (array) ($this->shopify($run, $config, 'GET', "/orders/{$this->shopifyId($config, 'order_id', 'order id')}/fulfillment_orders.json")['fulfillment_orders'] ?? []);

        return ['fulfillment_orders' => $orders, 'count' => count($orders)];
    }
}
