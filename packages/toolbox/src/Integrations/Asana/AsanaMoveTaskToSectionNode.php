<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Task to Section', 'Moves a task to a section of one of its projects.', ActionEffect::Write)]
class AsanaMoveTaskToSectionNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'workspace_id' => $this->workspaceField(),
            'project_id' => $this->projectField(),
            'section_id' => Field::required(Field::dynamic('Section', 'asana.sections', null, 'Done', dependsOn: ['project_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $section = $this->gid($config, 'section_id', 'The section');

        $this->asana($run, $config, 'POST', "/sections/{$section}/addTask", [], ['task' => $id]);

        return ['moved' => true, 'task_id' => $id, 'section_id' => $section];
    }
}
