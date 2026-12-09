<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Customers', 'Finds customers by name, email, phone, tag or city, such as email:ada@example.com or tag:vip.', ActionEffect::Read)]
class ShopifySearchCustomersNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Query', 'Words to find, or field:value such as email:ada@example.com, tag:vip, country:Canada.', 'email:ada@example.com')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/customers/search.json', 'customers', ['query' => $this->requiredString($config, 'query', 'The query')]);
    }
}
