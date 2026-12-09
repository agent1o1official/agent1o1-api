<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get My Issues', 'Lists the issues assigned to the connected account.', ActionEffect::Read)]
class JiraGetMyIssuesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'include_resolved' => Field::boolean('Include resolved issues'),
            'project' => Field::dynamic('Project', 'jira.projects', 'Only issues of this project.', 'APP'),
            'limit' => Field::integer('Max results', null, 25, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $clauses = ['assignee = currentUser()'];

        if (($config['include_resolved'] ?? false) !== true) {
            $clauses[] = 'resolution = Unresolved';
        }

        if (filled($config['project'] ?? null)) {
            $clauses[] = 'project = '.$this->jqlString($this->projectKey($config));
        }

        $issues = $this->searchIssues($run, $config, implode(' AND ', $clauses).' ORDER BY updated DESC', $this->limit($config, 25, 500));

        return ['issues' => $issues, 'count' => count($issues)];
    }
}
