<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Sequences', 'Lists the account\'s email sequences.', ActionEffect::Read)]
class KitListSequencesNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sequences = $this->listAll($run, $config, '/sequences', 'sequences', [], 1000);

        return ['sequences' => array_map(fn (array $sequence): array => ['id' => $sequence['id'] ?? null, 'name' => $sequence['name'] ?? null, 'hold' => $sequence['hold'] ?? null, 'repeat' => $sequence['repeat'] ?? null, 'created_at' => $sequence['created_at'] ?? null], $sequences), 'count' => count($sequences)];
    }
}
