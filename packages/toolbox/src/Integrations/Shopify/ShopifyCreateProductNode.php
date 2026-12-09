<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Product', 'Creates a product, with one variant or several.', ActionEffect::Write)]
class ShopifyCreateProductNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', null, 'Cotton t-shirt')),
            'body_html' => Field::textarea('Description', 'HTML is allowed.'),
            'vendor' => Field::text('Vendor'),
            'product_type' => Field::text('Product type'),
            'status' => Field::select('Status', ['' => 'Leave as it is', 'active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived']),
            'tags' => Field::advanced(Field::list('Tags')),
            'price' => Field::text('Price', 'For a product with one variant.', '19.99'),
            'sku' => Field::text('SKU'),
            'variants' => Field::advanced(Field::json('Variants', 'A list of {"price": "19.99", "sku": "TS-S", "option1": "Small"}. Replaces the price and SKU above.', 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $variants = array_values(array_filter($this->decoded($config['variants'] ?? null, 'The variants') ?? [], 'is_array'));

        if ($variants === [] && filled($config['price'] ?? null)) {
            $variants = [array_filter(['price' => $this->price($config, 'price', 'The price'), 'sku' => filled($config['sku'] ?? null) ? (string) $config['sku'] : null])];
        }

        foreach ($variants as $index => $variant) {
            $variants[$index] = isset($variant['price']) ? [...$variant, 'price' => $this->price($variant, 'price', 'The price')] : $variant;
        }

        return (array) ($this->shopify($run, $config, 'POST', '/products.json', ['product' => [
            ...$this->filled($config, ['title', 'body_html', 'vendor', 'product_type', 'status']),
            'title' => $this->requiredString($config, 'title', 'The title'),
            'tags' => $this->tags($config),
            'variants' => $variants !== [] ? $variants : null,
        ]])['product'] ?? []);
    }
}
