<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Owners', 'Lists the HubSpot users who can own records, with their ids.', ActionEffect::Read)]
class HubSpotListOwnersNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $owners = [];
        $after = null;

        do {
            $page = $this->hubspot($run, $config, 'GET', '/crm/v3/owners', ['limit' => 100, 'after' => $after]);
            array_push($owners, ...array_values(array_filter((array) ($page['results'] ?? []), 'is_array')));
            $after = data_get($page, 'paging.next.after');
        } while ($after !== null && count($owners) < 1000);

        return ['owners' => array_map(fn (array $owner): array => ['id' => isset($owner['id']) ? (string) $owner['id'] : null, 'user_id' => $owner['userId'] ?? null, 'email' => $owner['email'] ?? null, 'name' => trim(($owner['firstName'] ?? '').' '.($owner['lastName'] ?? '')) ?: null], $owners), 'count' => count($owners)];
    }
}
