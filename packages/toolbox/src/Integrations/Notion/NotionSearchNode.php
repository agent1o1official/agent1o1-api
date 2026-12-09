<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search', 'Finds pages and databases the connection can see, by title.', ActionEffect::Read)]
class NotionSearchNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::text('Search text', 'Matches titles. Leave empty to list the most recently edited.'),
            'object' => Field::select('Look for', ['all' => 'Pages and databases', 'page' => 'Pages', 'database' => 'Databases'], default: 'all'),
            'order' => Field::select('Order', ['descending' => 'Most recently edited first', 'ascending' => 'Least recently edited first'], default: 'descending'),
            'limit' => Field::integer('Limit', 'The most results to return (up to 200).', 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $config['object'] ?? 'all';
        $results = $this->searchObjects(
            $run,
            $config,
            in_array($object, ['page', 'database'], true) ? $object : null,
            trim((string) ($config['query'] ?? '')),
            ($config['order'] ?? 'descending') === 'ascending' ? 'ascending' : 'descending',
            max(1, min(200, (int) ($config['limit'] ?? 25))),
        );

        return ['results' => $results, 'count' => count($results)];
    }
}
