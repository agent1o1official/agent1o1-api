<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Completed Tasks', 'Lists the tasks marked done lately.', ActionEffect::Read)]
#[Trigger('Google Tasks: Task completed', 'Starts the flow when a task is marked done.', itemsPath: 'items', pollMinutes: 10)]
class GoogleTasksListCompletedTasksNode extends AbstractGoogleTasksNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for tasks finished since it last ran.
     */
    private const int TRIGGER_WINDOW_HOURS = 24;

    protected function configFields(): array
    {
        return [
            'task_list_id' => Field::dynamic('Task list', 'google_tasks.lists', 'Defaults to your main list.', '@default'),
            'completed_within_hours' => Field::integer('Completed within (hours)', 'Only tasks finished this recently.', 24, 1, 720),
            'max_results' => Field::integer('Max results', null, 50, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->googleTasksClient($run, $config)->get($this->tasksPath($config), [
            'maxResults' => $config['max_results'] ?? 50,
            'showCompleted' => 'true',
            // Finished tasks are "hidden" once the list is cleared; they still count.
            'showHidden' => 'true',
            'completedMin' => now()->subHours((int) ($config['completed_within_hours'] ?? 24))->utc()->format('Y-m-d\TH:i:s.000\Z'),
        ]);
    }

    /**
     * A task is completed once; reopening and finishing it again is a new
     * completion, told apart by the time it finished.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':'.($item['completed'] ?? '') : '';
    }

    /**
     * Look back as far as the poll window, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'completed_within_hours' => self::TRIGGER_WINDOW_HOURS, 'max_results' => 100];
    }
}
