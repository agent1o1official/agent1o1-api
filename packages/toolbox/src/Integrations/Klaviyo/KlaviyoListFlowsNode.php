<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Flows', 'Lists the account\'s flows (automations) with their status.', ActionEffect::Read)]
class KlaviyoListFlowsNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        [$flows] = $this->listAll($run, $config, '/flows', [], 1000, 50);

        return ['flows' => array_map(fn (array $flow): array => ['id' => $flow['id'] ?? null, 'name' => data_get($flow, 'attributes.name'), 'status' => data_get($flow, 'attributes.status'), 'archived' => data_get($flow, 'attributes.archived'), 'trigger_type' => data_get($flow, 'attributes.trigger_type'), 'created_at' => data_get($flow, 'attributes.created')], $flows), 'count' => count($flows)];
    }
}
