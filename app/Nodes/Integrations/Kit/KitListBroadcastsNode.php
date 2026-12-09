<?php

namespace App\Nodes\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Broadcasts', 'Lists broadcasts (one-off emails), newest first.', ActionEffect::Read)]
class KitListBroadcastsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $broadcasts = $this->listAll($run, $config, '/broadcasts', 'broadcasts', [], $this->limit($config, 50));

        return ['broadcasts' => array_map($this->shapeBroadcast(...), $broadcasts), 'count' => count($broadcasts)];
    }
}
