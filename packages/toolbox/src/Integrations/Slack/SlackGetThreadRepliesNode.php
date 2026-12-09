<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Thread Replies', 'Reads a message and the replies under it.', ActionEffect::Read)]
class SlackGetThreadRepliesNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'thread_ts' => Field::required(Field::text('Thread timestamp', 'The "ts" of the message that started the thread.', '1700000000.000100')),
            'limit' => Field::integer('Limit', 'Maximum messages to return.', 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'conversations.replies', $config, [
            'channel' => $config['channel'],
            'ts' => $config['thread_ts'],
            'limit' => $config['limit'] ?? 100,
        ]);
    }
}
