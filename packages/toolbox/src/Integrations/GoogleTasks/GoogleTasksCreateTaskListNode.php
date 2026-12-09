<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Task List', 'Creates a new task list.', ActionEffect::Write)]
class GoogleTasksCreateTaskListNode extends AbstractGoogleTasksNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('List name', null, 'Groceries')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->googleTasksClient($run, $config)->post('/users/@me/lists', ['title' => $config['title']]);
    }
}
