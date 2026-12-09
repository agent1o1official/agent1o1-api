<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people of the Jira site, or finds some by name or email.', ActionEffect::Read)]
class JiraListUsersNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'query' => Field::text('Name or email contains', 'Leave empty to list everyone.'),
            'include_inactive' => Field::boolean('Include people who left'),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $limit = $this->limit($config, 50, 500);

        $users = filled($config['query'] ?? null)
            ? array_values(array_filter($this->request($run, $config, 'GET', '/user/search', ['query' => (string) $config['query'], 'maxResults' => min(100, $limit)]), 'is_array'))
            : $this->listPages($run, $config, '/users/search', [], null, $limit);

        $users = array_values(array_filter($users, fn (array $user): bool => ($user['accountType'] ?? 'atlassian') === 'atlassian' && (($config['include_inactive'] ?? false) === true || ($user['active'] ?? true) === true)));

        return ['users' => array_map($this->shapeUser(...), $users), 'count' => count($users)];
    }
}
