<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on a task, newest first.', ActionEffect::Read)]
class ClickUpListCommentsNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comments = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', '/task/'.$this->taskId($config).'/comment')['comments'] ?? []), 'is_array'));

        return ['comments' => array_map(fn (array $comment): array => ['id' => isset($comment['id']) ? (string) $comment['id'] : null, 'text' => $comment['comment_text'] ?? null, 'author' => data_get($comment, 'user.username'), 'date' => $this->isoFromMillis($comment['date'] ?? null), 'resolved' => (bool) ($comment['resolved'] ?? false)], $comments), 'count' => count($comments)];
    }
}
