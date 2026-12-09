<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Project', 'Reads a project. Says whether it exists.', ActionEffect::Read)]
class ZohoProjectsGetProjectNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'project_id', 'The project');
        $response = $this->projectsResponse($run, $config, 'GET', "/projects/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeProject((array) ($response->json('projects.0') ?? $response->json())), 'found' => true];
    }
}
