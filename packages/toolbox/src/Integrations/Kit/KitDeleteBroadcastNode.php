<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Broadcast', 'Deletes a broadcast that has not been sent.', ActionEffect::Destructive)]
class KitDeleteBroadcastNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id', null, '123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'broadcast_id', 'The broadcast id');

        $this->kit($run, $config, 'DELETE', "/broadcasts/{$id}");

        return ['deleted' => true, 'broadcast_id' => $id];
    }
}
