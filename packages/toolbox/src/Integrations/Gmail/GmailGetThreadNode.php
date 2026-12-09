<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Thread', 'Reads a whole conversation: every message in it, oldest first.', ActionEffect::Read)]
class GmailGetThreadNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'thread_id' => Field::required(Field::dynamic('Thread', 'gmail.threads', 'Pick a conversation, or map a thread ID from an earlier step.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, '/users/me/threads/'.rawurlencode((string) $config['thread_id']), $config);
    }
}
