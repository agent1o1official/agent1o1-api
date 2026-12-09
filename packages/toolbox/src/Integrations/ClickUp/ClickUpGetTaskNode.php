<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Task', 'Reads a task with its status, assignees, tags, dates and subtasks.', ActionEffect::Read)]
class ClickUpGetTaskNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $task = $this->clickup($run, $config, 'GET', '/task/'.$this->taskId($config), ['include_subtasks' => true]);

        return [...$this->shapeTask($task), 'subtasks' => array_values(array_map(fn (array $subtask): array => ['id' => $subtask['id'] ?? null, 'name' => $subtask['name'] ?? null, 'status' => data_get($subtask, 'status.status')], array_filter((array) ($task['subtasks'] ?? []), 'is_array')))];
    }
}
