<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tables', 'Lists the tables of a base with their fields and views.', ActionEffect::Read)]
class AirtableListTablesNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->airtable($run, $config, 'GET', '/meta/bases/'.$this->baseId($config).'/tables');
        $tables = array_values(array_filter((array) ($found['tables'] ?? []), 'is_array'));

        return ['tables' => array_map(fn (array $table): array => [
            'id' => $table['id'] ?? null,
            'name' => $table['name'] ?? null,
            'primary_field' => collect((array) ($table['fields'] ?? []))->firstWhere('id', $table['primaryFieldId'] ?? null)['name'] ?? null,
            'fields' => array_values(array_map(fn (array $field): array => ['id' => $field['id'] ?? null, 'name' => $field['name'] ?? null, 'type' => $field['type'] ?? null], array_filter((array) ($table['fields'] ?? []), 'is_array'))),
            'views' => array_values(array_map(fn (array $view): array => ['id' => $view['id'] ?? null, 'name' => $view['name'] ?? null, 'type' => $view['type'] ?? null], array_filter((array) ($table['views'] ?? []), 'is_array'))),
        ], $tables), 'count' => count($tables)];
    }
}
