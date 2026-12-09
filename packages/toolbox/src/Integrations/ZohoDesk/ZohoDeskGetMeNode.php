<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected agent and checks the connection works.', ActionEffect::Read)]
class ZohoDeskGetMeNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->desk($run, $config, 'GET', '/myinfo');

        return ['id' => isset($me['id']) ? (string) $me['id'] : null, 'name' => trim(($me['firstName'] ?? '').' '.($me['lastName'] ?? '')) ?: null, 'email' => $me['emailId'] ?? null, 'role' => $me['roleName'] ?? null];
    }
}
