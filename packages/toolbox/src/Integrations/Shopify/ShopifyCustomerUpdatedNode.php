<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Customer Updated', 'Lists customers that changed lately. As a trigger it starts the flow each time a customer changes, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: Customer updated', 'Starts the flow each time a customer changes (details, tags, consent), with the customer as they are now.')]
class ShopifyCustomerUpdatedNode extends ShopifyListCustomersNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    public function webhookTopic(): ?string
    {
        return 'customers/update';
    }

    protected function stamp(): string
    {
        return 'updated_at';
    }
}
