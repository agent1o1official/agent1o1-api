<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Segments', 'Lists the account\'s segments.', ActionEffect::Read)]
class KlaviyoListSegmentsNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        [$segments] = $this->listAll($run, $config, '/segments', [], 1000, 10);

        return ['segments' => array_map(fn (array $segment): array => ['id' => $segment['id'] ?? null, 'name' => data_get($segment, 'attributes.name'), 'active' => data_get($segment, 'attributes.is_active'), 'created_at' => data_get($segment, 'attributes.created')], $segments), 'count' => count($segments)];
    }
}
