<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Complete Draft Order', 'Turns a draft order into an order, paid or waiting for payment.', ActionEffect::Write)]
class ShopifyCompleteDraftOrderNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'draft_order_id' => Field::required(Field::text('Draft order ID', null, '994118539')),
            'payment_pending' => Field::boolean('Leave payment pending', 'On: the order waits for payment. Off: it is marked paid.', true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'draft_order_id', 'draft order id');

        return (array) ($this->shopify($run, $config, 'PUT', "/draft_orders/{$id}/complete.json", [], ['payment_pending' => filter_var($config['payment_pending'] ?? true, FILTER_VALIDATE_BOOLEAN)])['draft_order'] ?? []);
    }
}
