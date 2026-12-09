<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('List Reactions', 'Lists the people who reacted to a message with an emoji.', ActionEffect::Read)]
class DiscordListReactionsNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_id' => Field::required(Field::text('Message id', null, '123456789012345678')),
            'emoji' => Field::required(Field::text('Emoji', 'The emoji itself (👍), or a server emoji as name:id.', '👍')),
            'limit' => Field::integer('Max results', null, 100, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $message = $this->id($config, 'message_id', 'The message');

        $users = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/channels/{$channel}/messages/{$message}/reactions/{$this->emoji($config)}", query: ['limit' => $this->limit($config, 100)]), 'is_array'));

        return ['users' => array_map(fn (array $user): array => $this->shapeUser($user), $users), 'count' => count($users), 'emoji' => trim((string) $config['emoji'], ' :')];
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
