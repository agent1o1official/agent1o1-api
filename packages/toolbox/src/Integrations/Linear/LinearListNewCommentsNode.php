<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Comments', 'Lists the comments made lately, newest first. As a trigger it starts the flow for each new comment.', ActionEffect::Read)]
#[Trigger('Linear: New comment', 'Starts the flow when someone comments on a Linear issue.', itemsPath: 'comments', pollMinutes: 1, newestFirst: true)]
class LinearListNewCommentsNode extends AbstractLinearNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for comments made since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'team' => Field::dynamic('Team', 'linear.teams', 'Only comments on issues of this team. Leave empty for every team.', 'Engineering'),
            'created_within_minutes' => Field::advanced(Field::integer('Made within (minutes)', 'Only comments written this recently.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 25, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $teamId = $this->resolveId($run, $config, 'team', $config['team'] ?? null);

        $filter = ['createdAt' => ['gte' => now()->subMinutes((int) ($config['created_within_minutes'] ?? 1440))->toIso8601String()]];

        if ($teamId !== null) {
            $filter['issue'] = ['team' => ['id' => ['eq' => $teamId]]];
        }

        $comments = $this->listAll(
            $run,
            $config,
            'query($filter: CommentFilter, $first: Int, $after: String) { comments(filter: $filter, first: $first, after: $after, orderBy: createdAt) { nodes { '.self::COMMENT_FIELDS.' } pageInfo { hasNextPage endCursor } } }',
            ['filter' => $filter],
            'comments',
            $this->limit($config, 25),
        );

        return ['comments' => array_map($this->shapeComment(...), $comments), 'count' => count($comments)];
    }

    /**
     * Look back as far as the poll window, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 250];
    }
}
