<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Updated Issues', 'Lists the issues changed lately, most recently changed first. As a trigger it starts the flow each time an issue is changed (not when it is made).', ActionEffect::Read)]
#[Trigger('Linear: Issue updated', 'Starts the flow when an existing Linear issue is changed.', itemsPath: 'issues', pollMinutes: 1, newestFirst: true)]
class LinearListUpdatedIssuesNode extends AbstractLinearNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * An issue edited this soon after it was made is the creation itself, not
     * a change to it.
     */
    private const int CREATION_GRACE_SECONDS = 30;

    /**
     * How far back a poll looks for changes since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            ...$this->issueFilterFields(teamRequired: true),
            'updated_within_minutes' => Field::advanced(Field::integer('Changed within (minutes)', 'Only issues changed this recently.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 10, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $since = now()->subMinutes((int) ($config['updated_within_minutes'] ?? 1440))->toIso8601String();

        $issues = $this->listAll($run, $config, $this->issuesQuery('updatedAt'), ['filter' => $this->issueFilter($run, $config, updatedSince: $since) ?: null], 'issues', $this->limit($config, 10));

        return ['issues' => array_map($this->shapeIssue(...), $issues), 'count' => count($issues)];
    }

    /**
     * Issues changed after they were made.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['issues'] ?? []),
            fn (mixed $issue): bool => is_array($issue) && $this->secondsEdited($issue) > self::CREATION_GRACE_SECONDS,
        ));
    }

    /**
     * An issue is a new item each time it changes: its id and last change.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':'.($item['updated_at'] ?? '') : '';
    }

    /**
     * Look back as far as the poll window, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'updated_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 250];
    }

    /**
     * Seconds between an issue's creation and its last change.
     *
     * @param  array<string, mixed>  $issue
     */
    private function secondsEdited(array $issue): int
    {
        if (! isset($issue['created_at'], $issue['updated_at'])) {
            return 0;
        }

        return max(0, (int) Carbon::parse((string) $issue['created_at'])->diffInSeconds(Carbon::parse((string) $issue['updated_at']), true));
    }
}
