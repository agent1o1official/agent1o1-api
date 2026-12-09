<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Updates', 'Lists the updates (comments) on an item, newest first.', ActionEffect::Read)]
class MondayListUpdatesNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
            'limit' => Field::integer('Max results', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->monday($run, $config, 'query ($ids: [ID!], $limit: Int) { items(ids: $ids) { updates(limit: $limit) { id text_body created_at creator { name } } } }', ['ids' => [$this->numericId($config, 'item_id', 'The item')], 'limit' => $this->limit($config, 25, 100)]);
        $updates = array_values(array_filter((array) data_get($found, 'items.0.updates', []), 'is_array'));

        return ['updates' => array_map(fn (array $update): array => ['id' => isset($update['id']) ? (string) $update['id'] : null, 'text' => $update['text_body'] ?? null, 'created_at' => $update['created_at'] ?? null, 'author' => data_get($update, 'creator.name')], $updates), 'count' => count($updates)];
    }
}
