<?php

namespace App\Nodes\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create Task List', 'Creates a new task list.', ActionEffect::Write)]
class GoogleTasksCreateTaskListNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('List name', null, 'Groceries')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->googleTasksClient($run, $config)->post('/users/@me/lists', ['title' => $config['title']]);
    }
}
