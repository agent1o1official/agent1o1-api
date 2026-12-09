<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Order', 'Changes the note, tags, email or phone of an order and leaves the rest as it is.', ActionEffect::Write)]
class ShopifyUpdateOrderNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
            'note' => Field::text('Note'),
            'tags' => Field::list('Tags', 'Replaces the order\'s tags.'),
            'email' => Field::text('Email'),
            'phone' => Field::advanced(Field::text('Phone')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'order_id', 'order id');
        $changes = [...$this->filled($config, ['note', 'email', 'phone']), 'tags' => $this->tags($config)];

        if (array_filter($changes, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Fill in something to change.');
        }

        return (array) ($this->shopify($run, $config, 'PUT', "/orders/{$id}.json", ['order' => ['id' => (int) $id, ...$changes]])['order'] ?? []);
    }
}
