<?php

namespace App\Nodes\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Locations', 'Lists the places the store keeps stock.', ActionEffect::Read)]
class ShopifyListLocationsNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $locations = array_values(array_filter((array) ($this->shopify($run, $config, 'GET', '/locations.json')['locations'] ?? []), 'is_array'));

        return ['locations' => $locations, 'count' => count($locations)];
    }
}
