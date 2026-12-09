<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Remove Reaction', 'Removes the bot\'s reaction, or another person\'s, from a message.', ActionEffect::Write)]
class DiscordRemoveReactionNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_id' => Field::required(Field::text('Message id', null, '123456789012345678')),
            'emoji' => Field::required(Field::text('Emoji', 'The emoji itself (👍), or a server emoji as name:id.', '👍')),
            'user_id' => Field::advanced(Field::text('Person', 'Whose reaction to remove. Leave empty for the bot\'s own.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $message = $this->id($config, 'message_id', 'The message');
        $user = $this->id($config, 'user_id', 'The person', required: false) ?? '@me';

        $this->discord($run, $config, 'DELETE', "/channels/{$channel}/messages/{$message}/reactions/{$this->emoji($config)}/{$user}");

        return ['removed' => true, 'channel_id' => $channel, 'message_id' => $message, 'emoji' => trim((string) $config['emoji'], ' :')];
    }

    /**
     * The emoji as the URL path wants it.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function emoji(array $config): string
    {
        $emoji = trim((string) ($config['emoji'] ?? ''), " :\t\n");

        return $emoji !== '' ? rawurlencode($emoji) : throw new InvalidArgumentException('The emoji is required.');
    }
}
