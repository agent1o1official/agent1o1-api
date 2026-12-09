<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove User from Group', 'Takes a person out of a user group.', ActionEffect::Destructive)]
class JiraRemoveUserFromGroupNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'group' => Field::required(Field::dynamic('Group', 'jira.groups', 'Pick a group, or give its name.', 'jira-developers')),
            'user' => Field::required(Field::dynamic('Person', 'jira.users', 'Pick someone, or give an email, name or account id.', 'ada@acme.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = $this->resolveUser($run, $config, $this->requiredString($config, 'user', 'The person'));
        $group = $this->requiredString($config, 'group', 'The group');

        $this->request($run, $config, 'DELETE', '/group/user', ['groupname' => $group, 'accountId' => $account]);

        return ['group' => $group, 'account_id' => $account, 'removed' => true];
    }
}
