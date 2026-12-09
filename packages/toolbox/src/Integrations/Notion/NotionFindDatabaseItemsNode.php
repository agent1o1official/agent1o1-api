<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Database Items', 'Finds the items of a database whose column has a value.', ActionEffect::Read)]
class NotionFindDatabaseItemsNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'database' => Field::required(Field::dynamic('Database', 'notion.databases', 'Pick a database, or paste its link or id.')),
            'column' => Field::required(Field::dynamic('Column', 'notion.properties', 'The column to look in.', dependsOn: ['database'])),
            'value' => Field::required(Field::text('Value', 'Text, a number, a choice name, a date, or true/false for a checkbox.')),
            'match' => Field::select('Match', ['equals' => 'Equals', 'contains' => 'Contains'], 'Contains works for text and for choices in a multi-select.', 'equals'),
            'limit' => Field::integer('Limit', 'The most items to return (up to 100).', 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $databaseId = $this->id($config, 'database', 'The database');
        $column = (string) $config['column'];
        $type = (string) ($this->get($run, "/databases/{$databaseId}", $config)['properties'][$column]['type'] ?? '');
        $value = (string) $config['value'];
        $operator = ($config['match'] ?? 'equals') === 'contains' ? 'contains' : 'equals';

        $condition = match ($type) {
            'title', 'rich_text', 'url', 'email', 'phone_number' => [$type => [$operator => $value]],
            'select', 'status' => [$type => ['equals' => $value]],
            'multi_select' => ['multi_select' => ['contains' => $value]],
            'number' => ['number' => ['equals' => (float) $value + 0]],
            'checkbox' => ['checkbox' => ['equals' => filter_var($value, FILTER_VALIDATE_BOOLEAN)]],
            'date' => ['date' => ['equals' => $value]],
            default => throw new \InvalidArgumentException($type === '' ? "Notion: the database has no column named \"{$column}\"." : "Notion: a {$type} column can't be searched here. Use Query Database with a filter."),
        };

        $items = $this->queryDatabase($run, $databaseId, $config, ['property' => $column, ...$condition], [], max(1, min(100, (int) ($config['limit'] ?? 25))));

        return ['items' => $items, 'count' => count($items), 'first' => $items[0] ?? null];
    }
}
