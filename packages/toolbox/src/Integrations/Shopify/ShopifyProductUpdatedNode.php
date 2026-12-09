<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Product Updated', 'Lists products that changed lately. As a trigger it starts the flow each time a product changes, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: Product updated', 'Starts the flow each time a product changes (price, stock, description), with the product as it is now.')]
class ShopifyProductUpdatedNode extends ShopifyListProductsNode
{
    protected function configFields(): array
    {
        return [
            ...$this->windowFields(),
        ];
    }

    public function webhookTopic(): ?string
    {
        return 'products/update';
    }

    protected function stamp(): string
    {
        return 'updated_at';
    }
}
