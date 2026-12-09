<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Set Column Value', 'Sets one column of an item from plain text: a status label, a number, text, a date (2026-03-31).', ActionEffect::Write)]
class MondaySetColumnNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
            'column_id' => Field::required(Field::dynamic('Column', 'monday.columns', null, 'Status', dependsOn: ['board_id'])),
            'value' => Field::required(Field::text('Value')),
            'create_labels' => Field::advanced(Field::boolean('Create missing labels', 'Add a status or dropdown label that does not exist yet.', false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $item = (array) ($this->monday($run, $config, 'mutation ($board: ID!, $item: ID!, $column: String!, $value: String!, $labels: Boolean) { change_simple_column_value(board_id: $board, item_id: $item, column_id: $column, value: $value, create_labels_if_missing: $labels) { id name } }', [
            'board' => $this->numericId($config, 'board_id', 'The board'),
            'item' => $this->numericId($config, 'item_id', 'The item'),
            'column' => $this->shortId($config, 'column_id', 'The column'),
            'value' => (string) ($config['value'] ?? ''),
            'labels' => (bool) ($config['create_labels'] ?? false),
        ])['change_simple_column_value'] ?? []);

        return ['id' => isset($item['id']) ? (string) $item['id'] : null, 'name' => $item['name'] ?? null, 'column_id' => trim((string) $config['column_id']), 'value' => (string) ($config['value'] ?? '')];
    }
}
