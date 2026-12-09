<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Query Database', 'Lists the items of a database, with an optional filter and order.', ActionEffect::Read)]
class NotionQueryDatabaseNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'database' => Field::required(Field::dynamic('Database', 'notion.databases', 'Pick a database, or paste its link or id.')),
            'filter' => Field::json('Filter (JSON)', 'A Notion filter, e.g. {"property": "Status", "status": {"equals": "Done"}}. Leave empty for every item.'),
            'sorts' => Field::json('Sorts (JSON)', 'A list, e.g. [{"property": "Due", "direction": "ascending"}]. Leave empty for the database order.', 'array'),
            'limit' => Field::integer('Limit', 'The most items to return (up to 500).', 100, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $items = $this->queryDatabase(
            $run,
            $this->id($config, 'database', 'The database'),
            $config,
            $this->jsonField($config, 'filter', 'Filter'),
            $this->jsonField($config, 'sorts', 'Sorts'),
            max(1, min(500, (int) ($config['limit'] ?? 100))),
        );

        return ['items' => $items, 'count' => count($items)];
    }
}
