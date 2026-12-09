<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Message', 'Edits a message the app posted earlier.', ActionEffect::Write)]
class SlackUpdateMessageNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'ts' => Field::required(Field::text('Message timestamp', 'The "ts" of the message, such as 1700000000.000100.', '1700000000.000100')),
            'text' => Field::required(Field::textarea('New text', 'Replaces the message.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'chat.update', $config, ['channel' => $config['channel'], 'ts' => $config['ts'], 'text' => $config['text']]);
    }
}
