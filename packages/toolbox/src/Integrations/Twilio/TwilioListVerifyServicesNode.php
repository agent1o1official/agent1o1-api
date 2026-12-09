<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Verify Services', 'Lists the Verify services of the account.', ActionEffect::Read)]
class TwilioListVerifyServicesNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $services = array_values(array_filter((array) data_get((array) $this->twilio($run, $config, 'GET', '/v2/Services', ['PageSize' => 100], 'verify'), 'services', []), 'is_array'));

        return ['services' => array_map(fn (array $service): array => ['sid' => $service['sid'] ?? null, 'friendly_name' => $service['friendly_name'] ?? null, 'code_length' => $service['code_length'] ?? null], $services), 'count' => count($services)];
    }
}
