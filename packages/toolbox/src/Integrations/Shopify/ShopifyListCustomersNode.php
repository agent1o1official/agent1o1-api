<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Customers', 'Lists customers, newest first. As a trigger it starts the flow once for each new customer, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: New customer', 'Starts the flow once for each new customer, with their name, email and addresses.')]
class ShopifyListCustomersNode extends AbstractShopifyTriggerNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    protected function path(): string
    {
        return '/customers.json';
    }

    protected function itemsKey(): string
    {
        return 'customers';
    }

    public function webhookTopic(): ?string
    {
        return 'customers/create';
    }
}
