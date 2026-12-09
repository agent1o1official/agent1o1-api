<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Project Update', 'Posts a status update on a project, with its health.', ActionEffect::External)]
class LinearCreateStatusUpdateNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'project' => Field::required(Field::dynamic('Project', 'linear.projects', 'Pick a project, or give its name or id.', 'Website relaunch')),
            'body' => Field::required(Field::textarea('Update', 'What happened. Markdown is supported.')),
            'health' => Field::select('Health', ['onTrack' => 'On track', 'atRisk' => 'At risk', 'offTrack' => 'Off track'], default: 'onTrack'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $input = array_filter([
            'projectId' => $this->resolveId($run, $config, 'project', $this->requiredString($config, 'project', 'The project')),
            'body' => $this->requiredString($config, 'body', 'The update'),
            'health' => filled($config['health'] ?? null) ? (string) $config['health'] : null,
        ], fn (mixed $value): bool => $value !== null);

        $data = $this->graphql($run, $config, 'mutation($input: ProjectUpdateCreateInput!) { projectUpdateCreate(input: $input) { success projectUpdate { '.self::STATUS_UPDATE_FIELDS.' } } }', ['input' => $input]);
        $this->assertSucceeded($data, 'projectUpdateCreate', 'post the update');

        return $this->shapeStatusUpdate((array) data_get($data, 'projectUpdateCreate.projectUpdate'));
    }
}
