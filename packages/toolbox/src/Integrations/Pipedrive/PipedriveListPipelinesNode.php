<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Pipelines and Stages', 'Lists the pipelines with their stages and ids.', ActionEffect::Read)]
class PipedriveListPipelinesNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $pipelines = $this->listAll($run, $config, '/pipelines', [], 200);
        $stages = $this->listAll($run, $config, '/stages', [], 500);

        return ['pipelines' => array_map(fn (array $pipeline): array => ['id' => $pipeline['id'] ?? null, 'name' => $pipeline['name'] ?? null, 'active' => (bool) ($pipeline['active'] ?? true), 'stages' => array_values(array_map(fn (array $stage): array => ['id' => $stage['id'] ?? null, 'name' => $stage['name'] ?? null, 'order' => $stage['order_nr'] ?? null], array_filter($stages, fn (array $stage): bool => ($stage['pipeline_id'] ?? null) === ($pipeline['id'] ?? false))))], $pipelines), 'count' => count($pipelines)];
    }
}
