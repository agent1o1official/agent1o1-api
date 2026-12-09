<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Page or Database Item', 'Changes the properties or icon of a page or a database item.', ActionEffect::Write)]
class NotionUpdatePageNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::dynamic('Page', 'notion.pages', 'Pick a page, or paste its link or id.')),
            'title' => Field::text('Title', 'A new title. Leave empty to keep it.'),
            'values' => Field::keyValue('Column values', 'For a database item: the column name and the plain value to set. Choices by name, several separated by commas, dates as 2026-03-01.'),
            'properties' => Field::json('Properties (JSON)', 'Notion property values, for column types the plain values above can\'t set (formulas excluded). Merged over the column values.'),
            'icon' => Field::advanced(Field::text('Icon', 'An emoji for the page icon.', '📝')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $pageId = $this->id($config, 'page', 'The page');
        $values = (array) ($config['values'] ?? []);
        $properties = $this->jsonField($config, 'properties', 'Properties');
        $title = trim((string) ($config['title'] ?? ''));

        if ($values !== [] || $title !== '') {
            $current = $this->get($run, "/pages/{$pageId}", $config);

            if (isset($current['parent']['database_id']) || $values !== []) {
                // A database item's columns decide how plain values are written (and which column is the title).
                $database = $this->databaseOfPage($run, $current, $config);

                if ($title !== '') {
                    $values[$this->titleColumn($database)] = $title;
                }

                $properties = [...$this->propertiesFromValues($database, $values), ...$properties];
            } else {
                $properties = ['title' => ['title' => $this->richText($title)], ...$properties];
            }
        }

        $icon = trim((string) ($config['icon'] ?? ''));

        if ($properties === [] && $icon === '') {
            throw new \InvalidArgumentException('Notion: give a title, column values, properties or an icon to change.');
        }

        return $this->shapePage($this->patch($run, "/pages/{$pageId}", $config, array_filter([
            'properties' => $properties === [] ? null : $properties,
            'icon' => $icon === '' ? null : ['type' => 'emoji', 'emoji' => $icon],
        ], fn (mixed $value): bool => $value !== null)));
    }
}
