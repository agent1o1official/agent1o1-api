<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Adjust Inventory Level', 'Adds to or takes from the stock of an item at a location (use a negative number to take).', ActionEffect::Write)]
class ShopifyAdjustInventoryLevelNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'inventory_item_id' => Field::required(Field::text('Inventory item ID', 'The variant\'s inventory_item_id.', '808950810')),
            'location_id' => Field::required(Field::dynamic('Location', 'shopify.locations', null, '905684977')),
            'adjustment' => Field::required(Field::integer('Change', 'Plus to add stock, minus to remove it.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        if (! is_numeric($config['adjustment'] ?? null) || (int) $config['adjustment'] === 0) {
            throw new InvalidArgumentException('The change is a whole number other than zero.');
        }

        return (array) ($this->shopify($run, $config, 'POST', '/inventory_levels/adjust.json', [
            'location_id' => (int) $this->shopifyId($config, 'location_id', 'location id'),
            'inventory_item_id' => (int) $this->shopifyId($config, 'inventory_item_id', 'inventory item id'),
            'available_adjustment' => (int) $config['adjustment'],
        ])['inventory_level'] ?? []);
    }
}
