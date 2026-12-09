<?php

namespace App\Nodes\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Verify Services', 'Lists the Verify services of the account.', ActionEffect::Read)]
class TwilioListVerifyServicesNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $services = array_values(array_filter((array) data_get((array) $this->twilio($run, $config, 'GET', '/v2/Services', ['PageSize' => 100], 'verify'), 'services', []), 'is_array'));

        return ['services' => array_map(fn (array $service): array => ['sid' => $service['sid'] ?? null, 'friendly_name' => $service['friendly_name'] ?? null, 'code_length' => $service['code_length'] ?? null], $services), 'count' => count($services)];
    }
}
