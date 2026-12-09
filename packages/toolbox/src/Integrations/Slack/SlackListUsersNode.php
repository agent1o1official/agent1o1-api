<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists users in the Slack workspace.', ActionEffect::Read)]
class SlackListUsersNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Limit', 'Maximum users to return.', 100, 1, 1000),
            'cursor' => Field::advanced(Field::text('Cursor', 'next_cursor from a previous page.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'users.list', $config, array_filter([
            'limit' => $config['limit'] ?? null,
            'cursor' => $config['cursor'] ?? null,
        ], fn ($value) => $value !== null));
    }
}
