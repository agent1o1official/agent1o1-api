<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Update', 'Posts an update (a comment) on an item.', ActionEffect::External)]
class MondayAddUpdateNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
            'text' => Field::required(Field::textarea('Update', 'Plain text or simple HTML.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $update = (array) ($this->monday($run, $config, 'mutation ($item: ID!, $body: String!) { create_update(item_id: $item, body: $body) { id text_body created_at creator { name } } }', ['item' => $this->numericId($config, 'item_id', 'The item'), 'body' => $this->requiredString($config, 'text', 'The update')])['create_update'] ?? []);

        return ['id' => isset($update['id']) ? (string) $update['id'] : null, 'item_id' => trim((string) $config['item_id']), 'text' => $update['text_body'] ?? null, 'created_at' => $update['created_at'] ?? null, 'author' => data_get($update, 'creator.name')];
    }
}
