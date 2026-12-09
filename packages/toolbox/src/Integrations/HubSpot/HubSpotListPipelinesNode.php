<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Pipelines', 'Lists the deal or ticket pipelines with their stages and ids.', ActionEffect::Read)]
class HubSpotListPipelinesNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::select('Of', ['deals' => 'Deals', 'tickets' => 'Tickets'], null, 'deals'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = ($config['object'] ?? 'deals') === 'tickets' ? 'tickets' : 'deals';
        $pipelines = array_values(array_filter((array) ($this->hubspot($run, $config, 'GET', "/crm/v3/pipelines/{$object}")['results'] ?? []), 'is_array'));

        return ['pipelines' => array_map(fn (array $pipeline): array => ['id' => $pipeline['id'] ?? null, 'label' => $pipeline['label'] ?? null, 'stages' => array_values(array_map(fn (array $stage): array => ['id' => $stage['id'] ?? null, 'label' => $stage['label'] ?? null, 'order' => $stage['displayOrder'] ?? null], array_filter((array) ($pipeline['stages'] ?? []), 'is_array')))], $pipelines), 'count' => count($pipelines)];
    }
}
