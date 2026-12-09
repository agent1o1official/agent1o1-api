<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Project', 'Deletes a project. Its issues stay, without a project.', ActionEffect::Destructive)]
class LinearDeleteProjectNode extends AbstractLinearNode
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

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { projectDelete(id: $id) { success } }', ['id' => $id]), 'projectDelete', 'delete the project');

        return ['deleted' => true, 'id' => $id];
    }
}
