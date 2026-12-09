<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('List Products', 'Lists products with their variants and images, newest first. As a trigger it starts the flow once for each new product, instantly.', ActionEffect::Read)]
#[Trigger('Shopify: New product', 'Starts the flow once for each new product, with its variants and images.')]
class ShopifyListProductsNode extends AbstractShopifyTriggerNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['' => 'Any', 'active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived']),
            'vendor' => Field::text('Vendor'),
            'product_type' => Field::text('Product type'),
            ...$this->windowFields(),
        ];
    }

    protected function path(): string
    {
        return '/products.json';
    }

    protected function itemsKey(): string
    {
        return 'products';
    }

    public function webhookTopic(): ?string
    {
        return 'products/create';
    }

    protected function filters(array $config): array
    {
        return [
            'status' => filled($config['status'] ?? null) ? (string) $config['status'] : null,
            'vendor' => filled($config['vendor'] ?? null) ? (string) $config['vendor'] : null,
            'product_type' => filled($config['product_type'] ?? null) ? (string) $config['product_type'] : null,
        ];
    }
}
