<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Reaction', 'Removes an emoji reaction the app added to a message.', ActionEffect::Write)]
class SlackRemoveReactionNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'ts' => Field::required(Field::text('Message timestamp', 'The "ts" of the message, such as 1700000000.000100.', '1700000000.000100')),
            'emoji' => Field::required(Field::text('Emoji', 'The emoji name without colons.', 'white_check_mark')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'reactions.remove', $config, [
            'channel' => $config['channel'],
            'timestamp' => $config['ts'],
            'name' => trim((string) $config['emoji'], ": \t\n\r"),
        ]);
    }
}
