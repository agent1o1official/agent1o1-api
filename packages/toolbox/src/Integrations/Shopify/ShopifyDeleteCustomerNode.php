<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Customer', 'Deletes a customer. Shopify refuses if they have orders. This can\'t be undone.', ActionEffect::Destructive)]
class ShopifyDeleteCustomerNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'shopify.customers', null, '207119551')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'customer_id', 'customer id');
        $this->shopify($run, $config, 'DELETE', "/customers/{$id}.json");

        return ['deleted' => true, 'customer_id' => $id];
    }
}
