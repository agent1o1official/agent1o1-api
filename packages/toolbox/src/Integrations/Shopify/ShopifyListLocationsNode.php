<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Locations', 'Lists the places the store keeps stock.', ActionEffect::Read)]
class ShopifyListLocationsNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $locations = array_values(array_filter((array) ($this->shopify($run, $config, 'GET', '/locations.json')['locations'] ?? []), 'is_array'));

        return ['locations' => $locations, 'count' => count($locations)];
    }
}
