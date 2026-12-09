<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find User by Email', 'Finds the Slack person with an email address.', ActionEffect::Read)]
class SlackFindUserByEmailNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email address', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'users.lookupByEmail', $config, ['email' => trim((string) $config['email'])]);
    }
}
