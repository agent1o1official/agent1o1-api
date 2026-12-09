<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Direct Message', 'Sends a private message to one person.', ActionEffect::External)]
class SlackSendDirectMessageNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'user' => Field::required(Field::dynamic('Person', 'slack.users', 'Pick a person, or enter a Slack user ID.', 'U0123456789')),
            'text' => Field::required(Field::textarea('Message', 'Supports Slack mrkdwn and {{templates}}.', 'Hi! Your report is ready.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        // A direct message goes to the conversation Slack opens (or reopens) with the person.
        $channel = $this->post($run, 'conversations.open', $config, ['users' => (string) $config['user']])['channel']['id'];

        return $this->post($run, 'chat.postMessage', $config, ['channel' => $channel, 'text' => $config['text']]);
    }
}
