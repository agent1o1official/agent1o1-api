<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Metrics', 'Lists the account\'s metrics (the kinds of event it records, like Placed Order).', ActionEffect::Read)]
class KlaviyoListMetricsNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        [$metrics] = $this->listAll($run, $config, '/metrics', [], 1000, 200);

        return ['metrics' => array_map(fn (array $metric): array => ['id' => $metric['id'] ?? null, 'name' => data_get($metric, 'attributes.name'), 'integration' => data_get($metric, 'attributes.integration.name'), 'created_at' => data_get($metric, 'attributes.created')], $metrics), 'count' => count($metrics)];
    }
}
