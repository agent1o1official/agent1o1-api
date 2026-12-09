<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Item', 'Adds a product or service with its price.', ActionEffect::External)]
class ZohoBooksCreateItemNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Consulting hour')),
            'rate' => Field::required(Field::text('Price', null, '120.00')),
            'description' => Field::advanced(Field::textarea('Description')),
            'sku' => Field::advanced(Field::text('SKU')),
            'unit' => Field::advanced(Field::text('Unit', null, 'hr')),
            'type' => Field::advanced(Field::select('Type', ['service' => 'Service', 'goods' => 'Goods'], null, 'service')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $rate = (string) ($config['rate'] ?? '');

        if (! is_numeric($rate) || (float) $rate < 0) {
            throw new InvalidArgumentException('The price must be a number.');
        }

        $item = $this->books($run, $config, 'POST', '/items', [], array_filter([
            'name' => $this->requiredString($config, 'name', 'The name'),
            'rate' => (float) $rate,
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'sku' => filled($config['sku'] ?? null) ? trim((string) $config['sku']) : null,
            'unit' => filled($config['unit'] ?? null) ? trim((string) $config['unit']) : null,
            'product_type' => ($config['type'] ?? 'service') === 'goods' ? 'goods' : 'service',
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeItem((array) ($item['item'] ?? []));
    }
}
