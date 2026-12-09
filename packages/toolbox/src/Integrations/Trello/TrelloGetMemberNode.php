<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected Trello member: their name and username. Checks the connection works.', ActionEffect::Read)]
class TrelloGetMemberNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->trello($run, $config, 'GET', '/members/me', ['fields' => 'id,fullName,username,email']);

        return ['id' => $me['id'] ?? null, 'name' => $me['fullName'] ?? null, 'username' => $me['username'] ?? null, 'email' => $me['email'] ?? null];
    }
}
