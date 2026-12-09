<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Join Channel', 'Adds the app to a public channel.', ActionEffect::Write)]
class SlackJoinChannelNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.join', $config, ['channel' => $config['channel']]);
    }
}
