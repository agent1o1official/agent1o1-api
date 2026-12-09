<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tasks', 'Lists the tasks in a task list.', ActionEffect::Read)]
#[Trigger('Google Tasks: New task', 'Starts the flow when a new task is added to a task list.', itemsPath: 'items')]
class GoogleTasksListTasksNode extends AbstractGoogleTasksNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'task_list_id' => Field::dynamic('Task list', 'google_tasks.lists', 'Defaults to your main list.', '@default'),
            'show_completed' => Field::boolean('Include completed tasks'),
            'due_before' => Field::datetime('Due before', 'Only tasks due before this date.'),
            'due_after' => Field::datetime('Due after', 'Only tasks due on or after this date.'),
            'max_results' => Field::integer('Max results', null, 20, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $includeCompleted = (bool) ($config['show_completed'] ?? false);

        return $this->googleTasksClient($run, $config)->get($this->tasksPath($config), [
            'maxResults' => $config['max_results'] ?? 20,
            'showCompleted' => $includeCompleted ? 'true' : 'false',
            'showHidden' => $includeCompleted ? 'true' : null,
            'dueMax' => $this->dueDate($config['due_before'] ?? null),
            'dueMin' => $this->dueDate($config['due_after'] ?? null),
            'updatedMin' => $config['updated_min'] ?? null,
        ]);
    }

    /**
     * Read the tasks changed in the last day, not the whole list: a task made
     * since the last poll was changed since the last poll, and one already
     * seen is never run twice.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 100, 'updated_min' => now()->subDay()->utc()->format('Y-m-d\TH:i:s.000\Z')];
    }
}
