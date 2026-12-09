<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Balance', 'Gets how much credit the account has left.', ActionEffect::Read)]
class TwilioGetBalanceNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $balance = (array) $this->twilio($run, $config, 'GET', '/Balance.json');

        return ['balance' => isset($balance['balance']) ? (float) $balance['balance'] : null, 'currency' => $balance['currency'] ?? null];
    }
}
