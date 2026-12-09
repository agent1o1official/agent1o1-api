<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the account type and sender reputation, and checks the API key works.', ActionEffect::Read)]
class SendGridGetAccountNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = (array) $this->sendgrid($run, $config, 'GET', '/user/account');

        return ['type' => $account['type'] ?? null, 'reputation' => $account['reputation'] ?? null];
    }
}
