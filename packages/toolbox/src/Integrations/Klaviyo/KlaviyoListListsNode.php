<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists', 'Lists the account\'s lists.', ActionEffect::Read)]
class KlaviyoListListsNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        [$lists] = $this->listAll($run, $config, '/lists', [], 1000, 10);

        return ['lists' => array_map($this->shapeList(...), $lists), 'count' => count($lists)];
    }
}
