<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Task to Project', 'Puts a task in a project, and in a section of it if you pick one. A task can be in many projects.', ActionEffect::Write)]
class AsanaAddTaskToProjectNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
            'section_id' => Field::advanced(Field::dynamic('Section', 'asana.sections', null, 'To do', dependsOn: ['project_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $project = $this->gid($config, 'project_id', 'The project');

        $this->asana($run, $config, 'POST', "/tasks/{$id}/addProject", [], ['project' => $project, 'section' => filled($config['section_id'] ?? null) ? $this->gid($config, 'section_id', 'The section') : null]);

        return ['added' => true, 'task_id' => $id, 'project_id' => $project];
    }
}
