<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Projects', 'Lists the projects of a workspace.', ActionEffect::Read)]
class AsanaListProjectsNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'include_archived' => Field::advanced(Field::boolean('Include archived projects', null, false)),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $projects = $this->listAll($run, $config, '/projects', ['workspace' => $this->workspace($run, $config), 'archived' => (bool) ($config['include_archived'] ?? false) ? null : false, 'opt_fields' => 'name,notes,archived,color,permalink_url,owner.name,due_on'], $this->limit($config, 50));

        return ['projects' => array_map(fn (array $project): array => ['id' => $project['gid'] ?? null, 'name' => $project['name'] ?? null, 'notes' => $project['notes'] ?? null, 'archived' => (bool) ($project['archived'] ?? false), 'color' => $project['color'] ?? null, 'url' => $project['permalink_url'] ?? null, 'owner' => data_get($project, 'owner.name'), 'due_on' => $project['due_on'] ?? null], $projects), 'count' => count($projects)];
    }
}
