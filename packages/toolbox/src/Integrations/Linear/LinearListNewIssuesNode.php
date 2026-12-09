<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Issues', 'Lists the issues created lately, newest first. As a trigger it starts the flow for each new issue.', ActionEffect::Read)]
#[Trigger('Linear: New issue', 'Starts the flow when an issue is created in Linear.', itemsPath: 'issues', pollMinutes: 1, newestFirst: true)]
class LinearListNewIssuesNode extends AbstractLinearNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for issues made since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            ...$this->issueFilterFields(teamRequired: true),
            'created_within_minutes' => Field::advanced(Field::integer('Created within (minutes)', 'Only issues made this recently.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 10, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $since = now()->subMinutes((int) ($config['created_within_minutes'] ?? 1440))->toIso8601String();

        $issues = $this->listAll($run, $config, $this->issuesQuery('createdAt'), ['filter' => $this->issueFilter($run, $config, createdSince: $since) ?: null], 'issues', $this->limit($config, 10));

        return ['issues' => array_map($this->shapeIssue(...), $issues), 'count' => count($issues)];
    }

    /**
     * Look back as far as the poll window, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 250];
    }
}
