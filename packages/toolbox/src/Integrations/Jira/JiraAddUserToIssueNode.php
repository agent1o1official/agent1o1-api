<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add User to Issue', 'Makes a person the assignee or reporter of an issue, or adds them as a watcher.', ActionEffect::Write)]
class JiraAddUserToIssueNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'role' => Field::required(Field::select('As', ['assignee' => 'Assignee', 'reporter' => 'Reporter', 'watcher' => 'Watcher'], default: 'assignee')),
            'user' => Field::required(Field::dynamic('Person', 'jira.users', 'Pick someone, or give an email, name or account id.', 'ada@acme.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $key = $this->issueKey($config);
        $role = (string) ($config['role'] ?? 'assignee');
        $account = $this->resolveUser($run, $config, $this->requiredString($config, 'user', 'The person'));

        match ($role) {
            'assignee' => $this->request($run, $config, 'PUT', '/issue/'.rawurlencode($key).'/assignee', [], ['accountId' => $account]),
            'reporter' => $this->request($run, $config, 'PUT', '/issue/'.rawurlencode($key), [], ['fields' => ['reporter' => ['accountId' => $account]]]),
            'watcher' => $this->request($run, $config, 'POST', '/issue/'.rawurlencode($key).'/watchers', [], $account),
            default => throw new InvalidArgumentException("\"{$role}\" is not assignee, reporter or watcher."),
        };

        return ['key' => $key, 'role' => $role, 'account_id' => $account];
    }
}
