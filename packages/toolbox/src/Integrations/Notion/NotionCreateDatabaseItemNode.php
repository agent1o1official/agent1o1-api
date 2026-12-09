<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Database Item', 'Adds an item (a row) to a database.', ActionEffect::External)]
class NotionCreateDatabaseItemNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'database' => Field::required(Field::dynamic('Database', 'notion.databases', 'Pick a database, or paste its link or id.')),
            'title' => Field::text('Title', 'The value of the database\'s title column.'),
            'values' => Field::keyValue('Column values', 'The column name and the plain value to set. Choices by name, several separated by commas, dates as 2026-03-01.'),
            'properties' => Field::json('Properties (JSON)', 'Notion property values, for column types the plain values above can\'t set (formulas excluded). Merged over the column values.'),
            'content' => Field::textarea('Content', 'Plain text for the body of the item. Every line becomes a paragraph.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $databaseId = $this->id($config, 'database', 'The database');
        $values = (array) ($config['values'] ?? []);
        $properties = $this->jsonField($config, 'properties', 'Properties');
        $title = trim((string) ($config['title'] ?? ''));

        if ($values !== [] || $title !== '') {
            $database = $this->get($run, "/databases/{$databaseId}", $config);

            if ($title !== '') {
                $values[$this->titleColumn($database)] = $title;
            }

            $properties = [...$this->propertiesFromValues($database, $values), ...$properties];
        }

        $blocks = $this->blocksFromText((string) ($config['content'] ?? ''), 'paragraph');

        $page = $this->post($run, '/pages', $config, array_filter([
            'parent' => ['database_id' => $databaseId],
            'properties' => $properties === [] ? new \stdClass : $properties,
            'children' => $blocks === [] ? null : array_slice($blocks, 0, self::APPEND_LIMIT),
        ], fn (mixed $value): bool => $value !== null));

        $this->appendInChunks($run, (string) $page['id'], $config, array_slice($blocks, self::APPEND_LIMIT));

        return $this->shapePage($page);
    }
}
