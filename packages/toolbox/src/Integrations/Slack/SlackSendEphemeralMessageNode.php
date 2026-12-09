<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Message Only One Person Sees', 'Posts a message in a channel that only one person can see.', ActionEffect::External)]
class SlackSendEphemeralMessageNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'user' => Field::required(Field::dynamic('Person', 'slack.users', 'Pick a person, or enter a Slack user ID.', 'U0123456789')),
            'text' => Field::required(Field::textarea('Message', 'Supports Slack mrkdwn and {{templates}}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'chat.postEphemeral', $config, ['channel' => $config['channel'], 'user' => $config['user'], 'text' => $config['text']]);
    }
}
