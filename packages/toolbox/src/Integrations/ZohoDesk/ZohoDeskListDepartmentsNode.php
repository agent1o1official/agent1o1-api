<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Departments', 'Lists the departments, whose ids a new ticket needs.', ActionEffect::Read)]
class ZohoDeskListDepartmentsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $departments = $this->listAll($run, $config, '/departments', [], 100);

        return ['departments' => array_map(fn (array $department): array => ['id' => isset($department['id']) ? (string) $department['id'] : null, 'name' => $department['name'] ?? null, 'enabled' => (bool) ($department['isEnabled'] ?? true)], $departments), 'count' => count($departments)];
    }
}
