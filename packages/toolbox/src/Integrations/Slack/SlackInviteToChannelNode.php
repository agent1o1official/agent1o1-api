<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Invite to Channel', 'Invites one or more users to a Slack channel.', ActionEffect::External)]
class SlackInviteToChannelNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to use. Pick one, or enter a channel ID.', 'C0123456789')),
            'users' => Field::required(Field::dynamic('Users', 'slack.users', 'The people to invite.', 'U0123456789', multiple: true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.invite', $config, [
            'channel' => $config['channel'],
            'users' => $config['users'],
        ]);
    }
}
