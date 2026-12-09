<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Task from Project', 'Takes a task out of a project. The task itself stays.', ActionEffect::Write)]
class AsanaRemoveTaskFromProjectNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $project = $this->gid($config, 'project_id', 'The project');

        $this->asana($run, $config, 'POST', "/tasks/{$id}/removeProject", [], ['project' => $project]);

        return ['removed' => true, 'task_id' => $id, 'project_id' => $project];
    }
}
