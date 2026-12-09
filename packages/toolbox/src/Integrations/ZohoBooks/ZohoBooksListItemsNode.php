<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Items', 'Lists the products and services you sell.', ActionEffect::Read)]
class ZohoBooksListItemsNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'search' => Field::advanced(Field::text('Name contains')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $items = $this->listAll($run, $config, '/items', 'items', array_filter([
            'name_contains' => filled($config['search'] ?? null) ? trim((string) $config['search']) : null,
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['items' => array_map($this->shapeItem(...), $items), 'count' => count($items)];
    }
}
