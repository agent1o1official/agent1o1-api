<?php

namespace App\Nodes\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Account', 'Gets the account\'s name, status and type (trial or full).', ActionEffect::Read)]
class TwilioGetAccountNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $account = (array) $this->twilio($run, $config, 'GET', '.json');

        return ['sid' => $account['sid'] ?? null, 'friendly_name' => $account['friendly_name'] ?? null, 'status' => $account['status'] ?? null, 'type' => $account['type'] ?? null, 'date_created' => $this->date($account['date_created'] ?? null)];
    }
}
