<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Complete or Reopen Task', 'Marks a task completed, or opens it again.', ActionEffect::Write)]
class AsanaCompleteTaskNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'state' => Field::select('Mark as', ['done' => 'Completed', 'open' => 'Not completed'], null, 'done'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $done = ($config['state'] ?? 'done') !== 'open';

        $task = (array) $this->asana($run, $config, 'PUT', "/tasks/{$id}", ['opt_fields' => 'name,completed,completed_at'], ['completed' => $done])['data'];

        return ['id' => $task['gid'] ?? $id, 'name' => $task['name'] ?? null, 'completed' => (bool) ($task['completed'] ?? $done), 'completed_at' => $task['completed_at'] ?? null];
    }
}
