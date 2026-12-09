<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Reads the connected HubSpot account: its portal id, currency and time zone. Checks the connection works.', ActionEffect::Read)]
class HubSpotGetAccountNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = $this->hubspot($run, $config, 'GET', '/account-info/v3/details');

        return ['portal_id' => $account['portalId'] ?? null, 'currency' => $account['companyCurrency'] ?? null, 'time_zone' => $account['timeZone'] ?? null, 'data_hosting_location' => $account['dataHostingLocation'] ?? null];
    }
}
