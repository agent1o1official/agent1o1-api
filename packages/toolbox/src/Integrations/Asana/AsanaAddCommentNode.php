<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Comments on a task.', ActionEffect::External)]
class AsanaAddCommentNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'text' => Field::required(Field::textarea('Comment')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $story = (array) $this->asana($run, $config, 'POST', "/tasks/{$id}/stories", ['opt_fields' => 'text,created_at,created_by.name'], ['text' => $this->requiredString($config, 'text', 'The comment')])['data'];

        return ['id' => $story['gid'] ?? null, 'task_id' => $id, 'text' => $story['text'] ?? null, 'created_at' => $story['created_at'] ?? null, 'author' => data_get($story, 'created_by.name')];
    }
}
