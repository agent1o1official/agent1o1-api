<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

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

    public function execute(RunContext $run, array $config, array $context): array
    {
        $group = $this->request($run, $config, 'POST', '/group', [], ['name' => $this->requiredString($config, 'name', 'The group name')]);

        return ['id' => $group['groupId'] ?? null, 'name' => $group['name'] ?? null];
    }
}
