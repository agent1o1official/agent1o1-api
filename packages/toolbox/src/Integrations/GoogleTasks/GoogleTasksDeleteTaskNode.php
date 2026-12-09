<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Task', 'Deletes a task.', ActionEffect::Destructive)]
class GoogleTasksDeleteTaskNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'task_list_id' => Field::dynamic('Task list', 'google_tasks.lists', 'Defaults to your main list.', '@default'),
            'task_id' => Field::required(Field::dynamic('Task', 'google_tasks.tasks', 'Pick a task, or map a task ID from an earlier step.', uses: ['task_list_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->googleTasksClient($run, $config)->delete($this->tasksPath($config, (string) $config['task_id']));

        return ['deleted' => true, 'task_id' => $config['task_id']];
    }
}
