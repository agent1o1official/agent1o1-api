<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Broadcast', 'Gets a broadcast, with its content and send time.', ActionEffect::Read)]
class KitGetBroadcastNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id', 'From List Broadcasts or Create Broadcast.', '123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'broadcast_id', 'The broadcast id');
        $broadcast = (array) data_get((array) $this->kit($run, $config, 'GET', "/broadcasts/{$id}"), 'broadcast', []);

        return [...$this->shapeBroadcast($broadcast), 'content' => $broadcast['content'] ?? null];
    }
}
