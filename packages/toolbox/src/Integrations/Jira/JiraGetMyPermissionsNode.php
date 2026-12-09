<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get My Permissions', 'Checks what the connected account may do, in a project or on an issue.', ActionEffect::Read)]
class JiraGetMyPermissionsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'project' => Field::dynamic('Project', 'jira.projects', 'Check in this project.', 'APP'),
            'issue' => Field::text('Issue', 'Or check on this issue, e.g. APP-123.'),
            'permissions' => Field::text('Permissions', 'Comma-separated permission keys.', 'CREATE_ISSUES, EDIT_ISSUES, ADD_COMMENTS'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $keys = $this->csv($config['permissions'] ?? null) ?: ['BROWSE_PROJECTS', 'CREATE_ISSUES', 'EDIT_ISSUES', 'ADD_COMMENTS', 'ASSIGN_ISSUES', 'TRANSITION_ISSUES', 'DELETE_ISSUES', 'ADMINISTER_PROJECTS'];

        $answer = $this->request($run, $config, 'GET', '/mypermissions', [
            'projectKey' => filled($config['project'] ?? null) ? $this->projectKey($config) : null,
            'issueKey' => filled($config['issue'] ?? null) ? $this->issueKey($config) : null,
            'permissions' => implode(',', $keys),
        ]);

        $permissions = [];

        foreach ((array) ($answer['permissions'] ?? []) as $key => $permission) {
            $permissions[(string) $key] = (bool) ($permission['havePermission'] ?? false);
        }

        return ['permissions' => $permissions, 'granted' => array_keys(array_filter($permissions))];
    }
}
