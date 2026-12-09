<?php

namespace App\Nodes\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Person', 'Reads a person. Says whether it exists.', ActionEffect::Read)]
class PipedriveGetPersonNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Person id', 'The id from a previous step (a number).')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The person');
        $response = $this->pipedriveResponse($run, $config, 'GET', "/persons/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeRecord((array) $response->json('data')), 'found' => true];
    }
}
