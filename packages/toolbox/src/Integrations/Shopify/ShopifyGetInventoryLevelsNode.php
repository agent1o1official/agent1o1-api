<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Inventory Levels', 'Reads how many of an item are in stock, at one location or all of them.', ActionEffect::Read)]
class ShopifyGetInventoryLevelsNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'inventory_item_id' => Field::required(Field::text('Inventory item ID', 'The variant\'s inventory_item_id.', '808950810')),
            'location_id' => Field::dynamic('Location', 'shopify.locations', null, '905684977'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $levels = array_values(array_filter((array) ($this->shopify($run, $config, 'GET', '/inventory_levels.json', query: [
            'inventory_item_ids' => $this->shopifyId($config, 'inventory_item_id', 'inventory item id'),
            'location_ids' => $this->optionalShopifyId($config, 'location_id', 'location id'),
        ])['inventory_levels'] ?? []), 'is_array'));

        return ['inventory_levels' => $levels, 'count' => count($levels)];
    }
}
