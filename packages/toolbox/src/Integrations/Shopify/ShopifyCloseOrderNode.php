<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Close Order', 'Closes an order that is complete.', ActionEffect::Write)]
class ShopifyCloseOrderNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return (array) ($this->shopify($run, $config, 'POST', "/orders/{$this->shopifyId($config, 'order_id', 'order id')}/close.json", [])['order'] ?? []);
    }
}
