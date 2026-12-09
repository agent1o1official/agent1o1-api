<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Pipelines', 'Lists the deal pipelines with their stages.', ActionEffect::Read)]
class ActiveCampaignListPipelinesNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $pipelines = $this->listAll($run, $config, '/dealGroups', 'dealGroups', [], 100);
        $stages = $this->listAll($run, $config, '/dealStages', 'dealStages', [], 1000);

        return ['pipelines' => array_map(fn (array $pipeline): array => [
            'id' => (int) $pipeline['id'],
            'name' => $pipeline['title'] ?? null,
            'currency' => $pipeline['currency'] ?? null,
            'stages' => array_values(array_map(fn (array $stage): array => ['id' => (int) $stage['id'], 'name' => $stage['title'] ?? null, 'order' => isset($stage['order']) ? (int) $stage['order'] : null], array_filter($stages, fn (array $stage): bool => (int) ($stage['group'] ?? 0) === (int) $pipeline['id']))),
        ], $pipelines), 'count' => count($pipelines)];
    }
}
