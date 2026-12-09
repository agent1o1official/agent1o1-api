<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Issue Types', 'Lists the issue types of a project, or every type of the site.', ActionEffect::Read)]
class JiraListIssueTypesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'project' => Field::dynamic('Project', 'jira.projects', 'Only the types this project offers. Leave empty for every type.', 'APP'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $types = filled($config['project'] ?? null)
            ? array_values(array_filter((array) ($this->request($run, $config, 'GET', '/issue/createmeta/'.rawurlencode($this->projectKey($config)).'/issuetypes', ['maxResults' => 100])['issueTypes'] ?? []), 'is_array'))
            : array_values(array_filter($this->request($run, $config, 'GET', '/issuetype'), 'is_array'));

        return ['issue_types' => array_map(fn (array $type): array => ['id' => $type['id'] ?? null, 'name' => $type['name'] ?? null, 'description' => $type['description'] ?? null, 'subtask' => $type['subtask'] ?? false, 'hierarchy_level' => $type['hierarchyLevel'] ?? null], $types), 'count' => count($types)];
    }
}
