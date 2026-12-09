<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Variant', 'Changes the price, compare-at price, SKU or barcode of one variant.', ActionEffect::Write)]
class ShopifyUpdateVariantNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'variant_id' => Field::required(Field::text('Variant ID', 'Found in the product\'s variants.', '808950810')),
            'price' => Field::text('Price', null, '19.99'),
            'compare_at_price' => Field::text('Compare-at price', 'The crossed-out price. Leave empty to keep it.'),
            'sku' => Field::text('SKU'),
            'barcode' => Field::advanced(Field::text('Barcode')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'variant_id', 'variant id');
        $changes = [
            ...$this->filled($config, ['sku', 'barcode']),
            'price' => filled($config['price'] ?? null) ? $this->price($config, 'price', 'The price') : null,
            'compare_at_price' => filled($config['compare_at_price'] ?? null) ? $this->price($config, 'compare_at_price', 'The compare-at price') : null,
        ];

        if (array_filter($changes, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Fill in something to change.');
        }

        return (array) ($this->shopify($run, $config, 'PUT', "/variants/{$id}.json", ['variant' => ['id' => (int) $id, ...$changes]])['variant'] ?? []);
    }
}
