<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Profile', 'Reads the connected mailbox: its address and how many messages and conversations it holds.', ActionEffect::Read)]
class GmailGetProfileNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $profile = $this->get($run, '/users/me/profile', $config);

        return ['email' => $profile['emailAddress'] ?? null, 'messages_total' => $profile['messagesTotal'] ?? null, 'threads_total' => $profile['threadsTotal'] ?? null, 'history_id' => $profile['historyId'] ?? null];
    }
}
