<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Workspaces', 'Lists the workspaces the user belongs to, with their members.', ActionEffect::Read)]
class ClickUpListWorkspacesNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $teams = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', '/team')['teams'] ?? []), 'is_array'));

        return ['workspaces' => array_map(fn (array $team): array => ['id' => $team['id'] ?? null, 'name' => $team['name'] ?? null, 'members' => array_values(array_filter(array_map(fn (mixed $member): ?array => is_array($member) && isset($member['user']) ? ['id' => $member['user']['id'] ?? null, 'name' => $member['user']['username'] ?? null, 'email' => $member['user']['email'] ?? null] : null, (array) ($team['members'] ?? []))))], $teams), 'count' => count($teams)];
    }
}
