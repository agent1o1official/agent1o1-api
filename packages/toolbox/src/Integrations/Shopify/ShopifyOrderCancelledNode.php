<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Order Cancelled', 'Lists orders that were cancelled, most recently changed first. As a trigger it starts the flow once for each cancelled order, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: Order cancelled', 'Starts the flow once when an order is cancelled, with the reason and the order.')]
class ShopifyOrderCancelledNode extends ShopifyListOrdersNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    public function webhookTopic(): ?string
    {
        return 'orders/cancelled';
    }

    protected function stamp(): string
    {
        return 'updated_at';
    }

    protected function fixedFilters(): array
    {
        return ['status' => 'cancelled'];
    }

    /**
     * Paid and cancelled happen to an order once: a later edit of it is not another event.
     */
    protected function dedupeByChange(): bool
    {
        return false;
    }
}
