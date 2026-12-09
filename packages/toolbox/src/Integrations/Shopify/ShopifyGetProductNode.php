<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Product', 'Reads one product with its variants, options and images.', ActionEffect::Read)]
class ShopifyGetProductNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'product_id' => Field::required(Field::dynamic('Product', 'shopify.products', null, '632910392')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return (array) ($this->shopify($run, $config, 'GET', "/products/{$this->shopifyId($config, 'product_id', 'product id')}.json")['product'] ?? []);
    }
}
