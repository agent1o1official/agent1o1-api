<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Database', 'Creates a database inside a page.', ActionEffect::External)]
class NotionCreateDatabaseNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'parent_page' => Field::required(Field::dynamic('Parent page', 'notion.pages', 'The page to create it in. Pick one, or paste its link or id.')),
            'title' => Field::required(Field::text('Title')),
            'properties' => Field::json('Columns (JSON)', 'Notion column definitions, e.g. {"Name": {"title": {}}, "Status": {"select": {}}}. Leave empty for a single Name column.'),
            'is_inline' => Field::boolean('Show inline on the page', default: false),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $properties = $this->jsonField($config, 'properties', 'Columns');

        // A database needs exactly one title column.
        if (! collect($properties)->contains(fn (mixed $column): bool => is_array($column) && array_key_exists('title', $column))) {
            $properties = ['Name' => ['title' => new \stdClass], ...$properties];
        }

        return $this->shapeDatabase($this->post($run, '/databases', $config, [
            'parent' => ['type' => 'page_id', 'page_id' => $this->id($config, 'parent_page', 'The parent page')],
            'title' => $this->richText((string) $config['title']),
            'properties' => $properties,
            'is_inline' => (bool) ($config['is_inline'] ?? false),
        ]));
    }
}
