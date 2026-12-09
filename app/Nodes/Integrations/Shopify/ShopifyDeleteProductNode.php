<?php

namespace App\Nodes\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Product', 'Deletes a product and its variants. This can\'t be undone.', ActionEffect::Destructive)]
class ShopifyDeleteProductNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'product_id' => Field::required(Field::dynamic('Product', 'shopify.products', null, '632910392')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'product_id', 'product id');
        $this->shopify($run, $config, 'DELETE', "/products/{$id}.json");

        return ['deleted' => true, 'product_id' => $id];
    }
}
