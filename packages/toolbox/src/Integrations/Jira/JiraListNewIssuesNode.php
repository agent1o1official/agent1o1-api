<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Issues', 'Lists the issues created lately, newest first. As a trigger it starts the flow for each new issue.', ActionEffect::Read)]
#[Trigger('Jira: New issue', 'Starts the flow when an issue is created in Jira.', itemsPath: 'issues', pollMinutes: 1, newestFirst: true)]
class JiraListNewIssuesNode extends AbstractJiraNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for issues since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            ...$this->issueFilterFields(),
            'window_minutes' => Field::advanced(Field::integer('Created within (minutes)', 'Only issues made this recently.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 10, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $jql = $this->withClause($this->filterJql($run, $config), 'created >= -'.max(1, (int) ($config['window_minutes'] ?? 1440)).'m', 'created DESC');
        $issues = $this->searchIssues($run, $config, $jql, $this->limit($config, 10, 500));

        return ['issues' => $issues, 'count' => count($issues)];
    }

    /**
     * Look back as far as the poll window, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'window_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 100];
    }
}
