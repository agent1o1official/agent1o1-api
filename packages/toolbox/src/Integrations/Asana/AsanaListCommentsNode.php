<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on a task, oldest first. Activity entries (a task moved, completed) are left out.', ActionEffect::Read)]
class AsanaListCommentsNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $stories = $this->listAll($run, $config, '/tasks/'.$this->gid($config, 'task_id', 'The task').'/stories', ['opt_fields' => 'type,resource_subtype,text,created_at,created_by.name'], 500);
        $comments = array_values(array_filter($stories, fn (array $story): bool => ($story['type'] ?? '') === 'comment' || ($story['resource_subtype'] ?? '') === 'comment_added'));
        $comments = array_map(fn (array $story): array => ['id' => $story['gid'] ?? null, 'text' => $story['text'] ?? null, 'created_at' => $story['created_at'] ?? null, 'author' => data_get($story, 'created_by.name')], array_slice($comments, 0, $this->limit($config, 50, 500)));

        return ['comments' => $comments, 'count' => count($comments)];
    }
}
