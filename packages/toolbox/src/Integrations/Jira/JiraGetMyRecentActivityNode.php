<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get My Recent Activity', 'Lists issues changed lately that the connected account is assigned to, reported, watches or viewed.', ActionEffect::Read)]
class JiraGetMyRecentActivityNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'days' => Field::integer('Changed within (days)', null, 7, 1, 90),
            'limit' => Field::integer('Max results', null, 25, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $days = max(1, min(90, (int) ($config['days'] ?? 7)));
        $issues = $this->searchIssues($run, $config, "updated >= -{$days}d AND (assignee = currentUser() OR reporter = currentUser() OR watcher = currentUser() OR issuekey in issueHistory()) ORDER BY updated DESC", $this->limit($config, 25, 500));

        return ['issues' => $issues, 'count' => count($issues)];
    }
}
