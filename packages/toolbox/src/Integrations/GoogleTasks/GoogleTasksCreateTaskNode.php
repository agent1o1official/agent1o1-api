<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Task', 'Adds a task to a task list.', ActionEffect::Write)]
class GoogleTasksCreateTaskNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'task_list_id' => Field::dynamic('Task list', 'google_tasks.lists', 'Defaults to your main list.', '@default'),
            'title' => Field::required(Field::text('Title', null, 'Send the invoice')),
            'notes' => Field::textarea('Notes'),
            'due' => Field::datetime('Due date', 'Only the date is kept.'),
            'parent_id' => Field::dynamic('Parent task', 'google_tasks.tasks', 'Makes this a subtask.', uses: ['task_list_id']),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $parent = trim((string) ($config['parent_id'] ?? ''));
        $endpoint = $this->tasksPath($config).($parent !== '' ? '?'.http_build_query(['parent' => $parent]) : '');

        return $this->googleTasksClient($run, $config)->post($endpoint, array_filter([
            'title' => $config['title'],
            'notes' => trim((string) ($config['notes'] ?? '')) ?: null,
            'due' => $this->dueDate($config['due'] ?? null),
        ]));
    }
}
