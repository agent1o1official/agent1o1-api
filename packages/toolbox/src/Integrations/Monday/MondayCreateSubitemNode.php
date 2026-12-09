<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Subitem', 'Adds a subitem under an item.', ActionEffect::Write)]
class MondayCreateSubitemNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'item_id' => Field::required(Field::text('Parent item', 'The item id, from Create Item or List Items.')),
            'name' => Field::required(Field::text('Subitem name')),
            'column_values' => Field::advanced(Field::json('Column values (JSON)', 'By the subitem board\'s column ids.')),
            'create_labels' => Field::advanced(Field::boolean('Create missing labels', 'Add a status or dropdown label that does not exist yet.', false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $subitem = (array) ($this->monday($run, $config, 'mutation ($parent: ID!, $name: String!, $values: JSON, $labels: Boolean) { create_subitem(parent_item_id: $parent, item_name: $name, column_values: $values, create_labels_if_missing: $labels) { id name board { id } } }', [
            'parent' => $this->numericId($config, 'item_id', 'The item'),
            'name' => $this->requiredString($config, 'name', 'The subitem name'),
            'values' => $this->columnValues($config, required: false),
            'labels' => (bool) ($config['create_labels'] ?? false),
        ])['create_subitem'] ?? []);

        return ['id' => isset($subitem['id']) ? (string) $subitem['id'] : null, 'name' => $subitem['name'] ?? null, 'board_id' => isset($subitem['board']['id']) ? (string) $subitem['board']['id'] : null];
    }
}
