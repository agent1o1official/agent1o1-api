<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Conversation to Trash', 'Moves a whole conversation to the trash.', ActionEffect::Write)]
class GmailTrashThreadNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'thread_id' => Field::required(Field::dynamic('Thread', 'gmail.threads', 'The conversation to trash.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $thread = $this->post($run, '/users/me/threads/'.$this->pathId($config, 'thread_id', 'The conversation').'/trash', $config);

        return ['trashed' => true, 'thread_id' => $thread['id'] ?? $config['thread_id']];
    }
}
