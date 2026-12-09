<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Messages', 'Lists recent messages of a channel, newest first, optionally before or after a message.', ActionEffect::Read)]
class DiscordListMessagesNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'before' => Field::advanced(Field::text('Before message', 'Only messages older than this message id.')),
            'after' => Field::advanced(Field::text('After message', 'Only messages newer than this message id.')),
            'include_bots' => Field::boolean('Include messages from bots', null, true),
            'limit' => Field::integer('Max results', null, 50, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');

        $messages = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/channels/{$channel}/messages", query: [
            'limit' => $this->limit($config, 50),
            'before' => $this->id($config, 'before', 'The message', required: false),
            'after' => $this->id($config, 'after', 'The message', required: false),
        ]), 'is_array'));

        $includeBots = filter_var($config['include_bots'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $messages = array_values(array_filter($messages, fn (array $message): bool => $includeBots || ! data_get($message, 'author.bot', false)));

        return ['messages' => array_map(fn (array $message): array => $this->shapeMessage($message), $messages), 'count' => count($messages), 'channel_id' => $channel];
    }
}
