<?php

namespace App\Nodes\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Me', 'Reads the connected Pipedrive user and company. Checks the connection works.', ActionEffect::Read)]
class PipedriveGetMeNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $me = (array) ($this->pipedrive($run, $config, 'GET', '/users/me')['data'] ?? []);

        return ['id' => $me['id'] ?? null, 'name' => $me['name'] ?? null, 'email' => $me['email'] ?? null, 'company' => $me['company_name'] ?? null, 'currency' => $me['default_currency'] ?? null, 'admin' => (bool) ($me['is_admin'] ?? false)];
    }
}
