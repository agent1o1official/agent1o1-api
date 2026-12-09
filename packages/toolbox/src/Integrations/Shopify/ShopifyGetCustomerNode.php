<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Customer', 'Reads one customer with their addresses, tags and order totals.', ActionEffect::Read)]
class ShopifyGetCustomerNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'shopify.customers', null, '207119551')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return (array) ($this->shopify($run, $config, 'GET', "/customers/{$this->shopifyId($config, 'customer_id', 'customer id')}.json")['customer'] ?? []);
    }
}
