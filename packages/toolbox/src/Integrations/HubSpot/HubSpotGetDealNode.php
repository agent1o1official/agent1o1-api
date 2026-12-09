<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Deal', 'Reads a deal by id.', ActionEffect::Read)]
class HubSpotGetDealNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Deal', 'The id from a previous step (a number).')),
            'read_properties' => Field::advanced(Field::list('More properties to read', 'One property name per row.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The deal');
        $response = $this->hubspotResponse($run, $config, 'GET', "/crm/v3/objects/deals/{$id}", ['properties' => implode(',', $this->readProperties($config, 'deals'))]);

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeRecord((array) $response->json()), 'found' => true];
    }
}
