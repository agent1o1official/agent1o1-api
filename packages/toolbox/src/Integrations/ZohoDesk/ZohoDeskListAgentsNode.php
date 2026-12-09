<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Agents', 'Lists the support agents, to assign tickets to.', ActionEffect::Read)]
class ZohoDeskListAgentsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $agents = $this->listAll($run, $config, '/agents', ['status' => 'ACTIVE'], 200);

        return ['agents' => array_map(fn (array $agent): array => ['id' => isset($agent['id']) ? (string) $agent['id'] : null, 'name' => trim(($agent['firstName'] ?? '').' '.($agent['lastName'] ?? '')) ?: ($agent['name'] ?? null), 'email' => $agent['emailId'] ?? null], $agents), 'count' => count($agents)];
    }
}
