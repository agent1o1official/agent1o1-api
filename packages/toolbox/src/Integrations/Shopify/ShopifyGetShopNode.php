<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Shop', 'Reads the store\'s name, currency, plan and time zone.', ActionEffect::Read)]
class ShopifyGetShopNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return (array) ($this->shopify($run, $config, 'GET', '/shop.json')['shop'] ?? []);
    }
}
