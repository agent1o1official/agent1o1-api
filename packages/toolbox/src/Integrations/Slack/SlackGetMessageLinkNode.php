<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Message Link', 'Returns the permanent link to a message.', ActionEffect::Read)]
class SlackGetMessageLinkNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'ts' => Field::required(Field::text('Message timestamp', 'The "ts" of the message, such as 1700000000.000100.', '1700000000.000100')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'chat.getPermalink', $config, ['channel' => $config['channel'], 'message_ts' => $config['ts']]);
    }
}
