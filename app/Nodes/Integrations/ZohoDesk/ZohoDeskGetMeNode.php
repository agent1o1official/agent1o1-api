<?php

namespace App\Nodes\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Me', 'Reads the connected agent and checks the connection works.', ActionEffect::Read)]
class ZohoDeskGetMeNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $me = $this->desk($run, $config, 'GET', '/myinfo');

        return ['id' => isset($me['id']) ? (string) $me['id'] : null, 'name' => trim(($me['firstName'] ?? '').' '.($me['lastName'] ?? '')) ?: null, 'email' => $me['emailId'] ?? null, 'role' => $me['roleName'] ?? null];
    }
}
