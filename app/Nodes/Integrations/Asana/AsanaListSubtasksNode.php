<?php

namespace App\Nodes\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Subtasks', 'Lists the subtasks of a task.', ActionEffect::Read)]
class AsanaListSubtasksNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $tasks = $this->listAll($run, $config, '/tasks/'.$this->gid($config, 'task_id', 'The task').'/subtasks', ['opt_fields' => self::TASK_FIELDS], 100);

        return ['subtasks' => array_map($this->shapeTask(...), $tasks), 'count' => count($tasks)];
    }
}
