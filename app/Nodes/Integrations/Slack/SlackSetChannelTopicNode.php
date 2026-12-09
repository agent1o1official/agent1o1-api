<?php

namespace App\Nodes\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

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

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.setTopic', $config, ['channel' => $config['channel'], 'topic' => $config['topic']]);
    }
}
