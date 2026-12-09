<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Item Columns', 'Sets several column values of an item at once. Columns you leave out keep their values.', ActionEffect::Write)]
class MondayUpdateItemNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
            'column_values' => Field::required(Field::json('Column values (JSON)', 'By column id, e.g. {"status": {"label": "Done"}, "numbers": 42}.')),
            'create_labels' => Field::advanced(Field::boolean('Create missing labels', 'Add a status or dropdown label that does not exist yet.', false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $item = (array) ($this->monday($run, $config, 'mutation ($board: ID!, $item: ID!, $values: JSON!, $labels: Boolean) { change_multiple_column_values(board_id: $board, item_id: $item, column_values: $values, create_labels_if_missing: $labels) { '.self::ITEM_FIELDS.' } }', [
            'board' => $this->numericId($config, 'board_id', 'The board'),
            'item' => $this->numericId($config, 'item_id', 'The item'),
            'values' => $this->columnValues($config),
            'labels' => (bool) ($config['create_labels'] ?? false),
        ])['change_multiple_column_values'] ?? []);

        return $this->shapeItem($item);
    }
}
