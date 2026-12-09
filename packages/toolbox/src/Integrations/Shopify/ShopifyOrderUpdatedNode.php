<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Order Updated', 'Lists orders that changed lately, most recently changed first. As a trigger it starts the flow each time an order changes, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: Order updated', 'Starts the flow each time an order changes (paid, fulfilled, edited, tagged), with the order as it is now.')]
class ShopifyOrderUpdatedNode extends ShopifyListOrdersNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    public function webhookTopic(): ?string
    {
        return 'orders/updated';
    }

    protected function stamp(): string
    {
        return 'updated_at';
    }

    protected function fixedFilters(): array
    {
        return ['status' => 'any'];
    }
}
