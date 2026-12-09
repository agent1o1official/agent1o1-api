<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Profile', 'Reads the connected account: its name and email address.', ActionEffect::Read)]
class OutlookGetProfileNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->get($run, '/me', $config, ['$select' => 'id,displayName,mail,userPrincipalName']);

        return ['id' => $me['id'] ?? null, 'name' => $me['displayName'] ?? null, 'email' => $me['mail'] ?? $me['userPrincipalName'] ?? null, 'user_principal_name' => $me['userPrincipalName'] ?? null];
    }
}
