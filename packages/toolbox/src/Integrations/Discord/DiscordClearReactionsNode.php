<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Clear Reactions', 'Removes every reaction from a message, or every reaction of one emoji.', ActionEffect::Destructive)]
class DiscordClearReactionsNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_id' => Field::required(Field::text('Message id', null, '123456789012345678')),
            'emoji' => Field::text('Only this emoji', 'Leave empty to remove them all.', '👍'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $message = $this->id($config, 'message_id', 'The message');
        $emoji = trim((string) ($config['emoji'] ?? ''), " :\t\n");

        $this->discord($run, $config, 'DELETE', "/channels/{$channel}/messages/{$message}/reactions".($emoji !== '' ? '/'.rawurlencode($emoji) : ''));

        return ['cleared' => true, 'channel_id' => $channel, 'message_id' => $message, 'emoji' => $emoji !== '' ? $emoji : null];
    }
}
