<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Lead', 'Reads a lead. Says whether it exists.', ActionEffect::Read)]
class PipedriveGetLeadNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Lead id', 'The lead id (a UUID).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->leadId($config);
        $response = $this->pipedriveResponse($run, $config, 'GET', "/leads/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeRecord((array) $response->json('data')), 'found' => true];
    }
}
