<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Project', 'Gets one project, with its status, dates, lead and teams.', ActionEffect::Read)]
class LinearGetProjectNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'project' => Field::required(Field::dynamic('Project', 'linear.projects', 'Pick a project, or give its name or id.', 'Website relaunch')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resolveId($run, $config, 'project', $this->requiredString($config, 'project', 'The project'));

        $project = $this->graphql($run, $config, 'query($id: String!) { project(id: $id) { '.self::PROJECT_FIELDS.' } }', ['id' => $id])['project'] ?? null;

        return is_array($project) ? $this->shapeProject($project) : throw new RuntimeException('Linear has no such project.');
    }
}
