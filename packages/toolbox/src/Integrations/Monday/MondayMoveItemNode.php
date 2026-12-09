<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Item to Group', 'Moves an item to another group of its board.', ActionEffect::Write)]
class MondayMoveItemNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => $this->boardField(),
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
            'group_id' => Field::required($this->groupField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $item = (array) ($this->monday($run, $config, 'mutation ($item: ID!, $group: String!) { move_item_to_group(item_id: $item, group_id: $group) { id } }', ['item' => $this->numericId($config, 'item_id', 'The item'), 'group' => $this->shortId($config, 'group_id', 'The group')])['move_item_to_group'] ?? []);

        return ['moved' => true, 'item_id' => isset($item['id']) ? (string) $item['id'] : trim((string) $config['item_id']), 'group_id' => trim((string) $config['group_id'])];
    }
}
