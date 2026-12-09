<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Item', 'Deletes an item. monday.com keeps it in the trash for 30 days.', ActionEffect::Destructive)]
class MondayDeleteItemNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'item_id' => Field::required(Field::text('Item', 'The item id, from Create Item or List Items.', '1234567890')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'item_id', 'The item');

        $this->monday($run, $config, 'mutation ($item: ID!) { delete_item(item_id: $item) { id } }', ['item' => $id]);

        return ['deleted' => true, 'item_id' => $id];
    }
}
