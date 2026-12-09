<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Item', 'Reads one item with its column values, keyed by column title and by id.', ActionEffect::Read)]
class MondayGetItemNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->monday($run, $config, 'query ($ids: [ID!]) { items(ids: $ids) { '.self::ITEM_FIELDS.' } }', ['ids' => [$this->numericId($config, 'item_id', 'The item')]]);
        $item = (array) (($found['items'] ?? [])[0] ?? throw new RuntimeException('monday.com error: that item was not found, or the token cannot see it.'));

        return $this->shapeItem($item);
    }
}
