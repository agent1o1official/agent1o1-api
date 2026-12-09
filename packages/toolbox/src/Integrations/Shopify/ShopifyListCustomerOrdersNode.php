<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Customer Orders', 'Lists a customer\'s orders, newest first.', ActionEffect::Read)]
class ShopifyListCustomerOrdersNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'shopify.customers', null, '207119551')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, "/customers/{$this->shopifyId($config, 'customer_id', 'customer id')}/orders.json", 'orders', ['status' => 'any']);
    }
}
