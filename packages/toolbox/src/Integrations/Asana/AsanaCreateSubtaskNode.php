<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Subtask', 'Adds a subtask under a task.', ActionEffect::Write)]
class AsanaCreateSubtaskNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'name' => Field::required(Field::text('Name')),
            'notes' => Field::textarea('Description'),
            'assignee' => Field::advanced(Field::text('Assignee', 'me, an email address, or a user id.', 'me')),
            'due_on' => Field::advanced(Field::text('Due date', 'A day, like 2026-03-31.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $task = (array) $this->asana($run, $config, 'POST', "/tasks/{$id}/subtasks", ['opt_fields' => self::TASK_FIELDS], [
            'name' => $this->requiredString($config, 'name', 'The name'),
            'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null,
            'assignee' => filled($config['assignee'] ?? null) ? $this->person($config['assignee']) : null,
            'due_on' => $this->day($config, 'due_on'),
        ])['data'];

        return $this->shapeTask($task);
    }
}
