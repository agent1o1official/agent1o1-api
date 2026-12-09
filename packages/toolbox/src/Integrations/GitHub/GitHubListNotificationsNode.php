<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Notifications', 'Lists the connected account’s unread notifications.', ActionEffect::Read)]
class GitHubListNotificationsNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'all' => Field::boolean('Include read notifications'),
            'participating' => Field::boolean('Only where I am involved'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['notifications' => $this->get($run, '/notifications', $config, [
            'all' => ($config['all'] ?? false) ? 'true' : null,
            'participating' => ($config['participating'] ?? false) ? 'true' : null,
            'per_page' => $config['per_page'] ?? 30,
        ])];
    }
}
