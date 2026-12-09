<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Project', 'Reads a project with its sections.', ActionEffect::Read)]
class AsanaGetProjectNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'project_id', 'The project');
        $project = (array) $this->asana($run, $config, 'GET', "/projects/{$id}", ['opt_fields' => 'name,notes,archived,color,permalink_url,owner.name,due_on,current_status.title'])['data'];
        $sections = $this->listAll($run, $config, "/projects/{$id}/sections", ['opt_fields' => 'name'], 100);

        return ['id' => $project['gid'] ?? $id, 'name' => $project['name'] ?? null, 'notes' => $project['notes'] ?? null, 'archived' => (bool) ($project['archived'] ?? false), 'url' => $project['permalink_url'] ?? null, 'owner' => data_get($project, 'owner.name'), 'due_on' => $project['due_on'] ?? null, 'status' => data_get($project, 'current_status.title'), 'sections' => array_map(fn (array $section): array => ['id' => $section['gid'] ?? null, 'name' => $section['name'] ?? null], $sections)];
    }
}
