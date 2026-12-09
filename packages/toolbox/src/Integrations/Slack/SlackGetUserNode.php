<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get User', 'Reads a person: their name, title, time zone and email.', ActionEffect::Read)]
class SlackGetUserNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'user' => Field::required(Field::dynamic('Person', 'slack.users', 'Pick a person, or enter a Slack user ID.', 'U0123456789')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'users.info', $config, ['user' => $config['user']]);
    }
}
