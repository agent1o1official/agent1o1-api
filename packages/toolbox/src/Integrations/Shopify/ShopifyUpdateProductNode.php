<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Product', 'Changes the fields you fill in on a product and leaves the rest as they are.', ActionEffect::Write)]
class ShopifyUpdateProductNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'product_id' => Field::required(Field::dynamic('Product', 'shopify.products', null, '632910392')),
            'title' => Field::text('Title', null, 'Cotton t-shirt'),
            'body_html' => Field::textarea('Description', 'HTML is allowed.'),
            'vendor' => Field::text('Vendor'),
            'product_type' => Field::text('Product type'),
            'status' => Field::select('Status', ['' => 'Leave as it is', 'active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived']),
            'tags' => Field::advanced(Field::list('Tags')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'product_id', 'product id');

        return (array) ($this->shopify($run, $config, 'PUT', "/products/{$id}.json", ['product' => [
            ...$this->filled($config, ['title', 'body_html', 'vendor', 'product_type', 'status']),
            'id' => (int) $id,
            'tags' => $this->tags($config),
        ]])['product'] ?? []);
    }
}
