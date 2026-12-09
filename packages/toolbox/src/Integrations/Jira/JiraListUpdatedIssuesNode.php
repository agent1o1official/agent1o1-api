<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Updated Issues', 'Lists the issues changed lately, most recently changed first. As a trigger it starts the flow each time an issue is changed (not when it is made).', ActionEffect::Read)]
#[Trigger('Jira: Issue updated', 'Starts the flow when an existing Jira issue is changed.', itemsPath: 'issues', pollMinutes: 1, newestFirst: true)]
class JiraListUpdatedIssuesNode extends AbstractJiraNode implements SupportsTriggerMode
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
            'window_minutes' => Field::advanced(Field::integer('Changed within (minutes)', 'Only issues changed this recently.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 10, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $jql = $this->withClause($this->filterJql($run, $config), 'updated >= -'.max(1, (int) ($config['window_minutes'] ?? 1440)).'m', 'updated DESC');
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

    /**
     * An issue edited this soon after it was made is the creation itself, not
     * a change to it.
     */
    private const int CREATION_GRACE_SECONDS = 30;

    /**
     * Issues changed after they were made.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['issues'] ?? []),
            fn (mixed $issue): bool => is_array($issue) && isset($issue['created_at'], $issue['updated_at'])
                && Carbon::parse((string) $issue['created_at'])->diffInSeconds(Carbon::parse((string) $issue['updated_at']), true) > self::CREATION_GRACE_SECONDS,
        ));
    }

    /**
     * An issue is a new item each time it changes: its key and last change.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['key']) ? $item['key'].':'.($item['updated_at'] ?? '') : '';
    }
}
