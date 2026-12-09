<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Order Paid', 'Lists orders that have been paid, most recently changed first. As a trigger it starts the flow once for each order when it is paid, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: Order paid', 'Starts the flow once when an order is paid, with its items, customer and totals.')]
class ShopifyOrderPaidNode extends ShopifyListOrdersNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    public function webhookTopic(): ?string
    {
        return 'orders/paid';
    }

    protected function stamp(): string
    {
        return 'updated_at';
    }

    protected function fixedFilters(): array
    {
        return ['status' => 'any', 'financial_status' => 'paid'];
    }

    /**
     * Paid and cancelled happen to an order once: a later edit of it is not another event.
     */
    protected function dedupeByChange(): bool
    {
        return false;
    }
}
