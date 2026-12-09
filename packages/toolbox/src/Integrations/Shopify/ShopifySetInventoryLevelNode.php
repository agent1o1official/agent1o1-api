<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Inventory Level', 'Sets how many of an item are in stock at a location.', ActionEffect::Write)]
class ShopifySetInventoryLevelNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'inventory_item_id' => Field::required(Field::text('Inventory item ID', 'The variant\'s inventory_item_id.', '808950810')),
            'location_id' => Field::required(Field::dynamic('Location', 'shopify.locations', null, '905684977')),
            'available' => Field::required(Field::integer('In stock', null, null, 0)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        if (! is_numeric($config['available'] ?? null) || (int) $config['available'] < 0) {
            throw new InvalidArgumentException('The stock is a whole number, zero or more.');
        }

        return (array) ($this->shopify($run, $config, 'POST', '/inventory_levels/set.json', [
            'location_id' => (int) $this->shopifyId($config, 'location_id', 'location id'),
            'inventory_item_id' => (int) $this->shopifyId($config, 'inventory_item_id', 'inventory item id'),
            'available' => (int) $config['available'],
        ])['inventory_level'] ?? []);
    }
}
