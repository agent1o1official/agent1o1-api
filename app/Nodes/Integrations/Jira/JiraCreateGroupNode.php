<?php

namespace App\Nodes\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create Group', 'Creates a user group.', ActionEffect::External)]
class JiraCreateGroupNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'name' => Field::required(Field::text('Group name')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $group = $this->request($run, $config, 'POST', '/group', [], ['name' => $this->requiredString($config, 'name', 'The group name')]);

        return ['id' => $group['groupId'] ?? null, 'name' => $group['name'] ?? null];
    }
}
