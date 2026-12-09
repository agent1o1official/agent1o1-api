<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Task', 'Changes a task, or marks it done or not done. Fields you leave empty stay as they are.', ActionEffect::Write)]
class GoogleTasksUpdateTaskNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'task_list_id' => Field::dynamic('Task list', 'google_tasks.lists', 'Defaults to your main list.', '@default'),
            'task_id' => Field::required(Field::dynamic('Task', 'google_tasks.tasks', 'Pick a task, or map a task ID from an earlier step.', uses: ['task_list_id'])),
            'title' => Field::text('Title', 'Leave empty to keep it.'),
            'notes' => Field::textarea('Notes', 'Leave empty to keep them.'),
            'due' => Field::datetime('Due date', 'Leave empty to keep it. Only the date is kept.'),
            'status' => Field::select('Status', [
                'completed' => 'Done',
                'needsAction' => 'Not done',
            ], 'Leave empty to keep it as it is.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = trim((string) ($config['status'] ?? ''));

        $body = array_filter([
            'title' => trim((string) ($config['title'] ?? '')) ?: null,
            'notes' => trim((string) ($config['notes'] ?? '')) ?: null,
            'due' => $this->dueDate($config['due'] ?? null),
            'status' => $status !== '' ? $status : null,
        ], fn (mixed $value): bool => $value !== null);

        // Reopening a task must also clear the time it was finished (JSON null).
        if ($status === 'needsAction') {
            $body['completed'] = null;
        }

        if ($body === []) {
            throw new InvalidArgumentException('Google Tasks: choose at least one field to change.');
        }

        return $this->googleTasksClient($run, $config)->patch($this->tasksPath($config, (string) $config['task_id']), $body);
    }
}
