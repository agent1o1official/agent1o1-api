<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Comments on a task, optionally assigning the comment to someone.', ActionEffect::External)]
class ClickUpAddCommentNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
            'text' => Field::required(Field::textarea('Comment')),
            'assignee_id' => Field::advanced(Field::text('Assign the comment to', 'A user id.')),
            'notify_all' => Field::advanced(Field::boolean('Notify everyone on the task', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->taskId($config);
        $comment = $this->clickup($run, $config, 'POST', "/task/{$id}/comment", [], [
            'comment_text' => $this->requiredString($config, 'text', 'The comment'),
            'assignee' => filled($config['assignee_id'] ?? null) ? (int) $this->numericId($config, 'assignee_id', 'The assignee') : null,
            'notify_all' => (bool) ($config['notify_all'] ?? false),
        ]);

        return ['id' => isset($comment['id']) ? (string) $comment['id'] : null, 'task_id' => $id, 'date' => $this->isoFromMillis($comment['date'] ?? null)];
    }
}
