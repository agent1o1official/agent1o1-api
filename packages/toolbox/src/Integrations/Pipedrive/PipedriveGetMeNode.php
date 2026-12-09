<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected Pipedrive user and company. Checks the connection works.', ActionEffect::Read)]
class PipedriveGetMeNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = (array) ($this->pipedrive($run, $config, 'GET', '/users/me')['data'] ?? []);

        return ['id' => $me['id'] ?? null, 'name' => $me['name'] ?? null, 'email' => $me['email'] ?? null, 'company' => $me['company_name'] ?? null, 'currency' => $me['default_currency'] ?? null, 'admin' => (bool) ($me['is_admin'] ?? false)];
    }
}
