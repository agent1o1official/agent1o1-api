<?php

namespace App\Nodes\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Balance', 'Gets how much credit the account has left.', ActionEffect::Read)]
class TwilioGetBalanceNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $balance = (array) $this->twilio($run, $config, 'GET', '/Balance.json');

        return ['balance' => isset($balance['balance']) ? (float) $balance['balance'] : null, 'currency' => $balance['currency'] ?? null];
    }
}
