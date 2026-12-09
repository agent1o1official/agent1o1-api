<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Issues (JQL)', 'Finds issues with a JQL query.', ActionEffect::Read)]
class JiraSearchIssuesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'jql' => Field::required(Field::textarea('JQL', 'A Jira Query Language search, e.g. project = APP AND status = "In Progress" ORDER BY updated DESC.', 'project = APP AND priority = High')),
            'fields' => Field::advanced(Field::text('Fields to read', 'Comma-separated Jira field ids. Leave empty for the usual ones.')),
            'limit' => Field::integer('Max results', null, 25, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->csv($config['fields'] ?? null);
        $issues = $this->searchIssues($run, $config, $this->requiredString($config, 'jql', 'The JQL query'), $this->limit($config, 25, 500), $fields === [] ? null : $fields);

        return ['issues' => $issues, 'count' => count($issues)];
    }
}
