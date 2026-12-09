<?php

namespace App\Nodes\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Shop', 'Reads the store\'s name, currency, plan and time zone.', ActionEffect::Read)]
class ShopifyGetShopNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return (array) ($this->shopify($run, $config, 'GET', '/shop.json')['shop'] ?? []);
    }
}
