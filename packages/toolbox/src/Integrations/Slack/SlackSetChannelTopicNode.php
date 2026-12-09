<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Set Channel Topic', 'Sets a channel\'s topic.', ActionEffect::Write)]
class SlackSetChannelTopicNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'topic' => Field::required(Field::text('Topic', 'Up to 250 characters.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.setTopic', $config, ['channel' => $config['channel'], 'topic' => $config['topic']]);
    }
}
