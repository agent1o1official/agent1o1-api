<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Schema\Field;

/**
 * "New message in a channel". Discord only pushes messages to a bot that holds
 * an open gateway connection, which this app does not keep, so this trigger
 * reads the channel every minute: a new message starts a flow within about a
 * minute. Reading message text needs the bot's "Message Content" intent
 * switched on in the Developer Portal.
 */
#[Node('List New Messages', 'Lists the latest messages of a channel, newest first. As a trigger it starts the flow for each new message, within about a minute.')]
#[Trigger('Discord: New message', 'Starts the flow when a message is posted in a Discord channel. Checks every minute.', itemsPath: 'messages', pollMinutes: 1, newestFirst: true)]
class DiscordListNewMessagesNode extends DiscordListMessagesNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField('Channel', 'The channel to watch. Include threads by watching them separately.')),
            'include_bots' => Field::boolean('Include messages from bots', 'Turn off so the bot\'s own posts don\'t start the flow.', false),
            'limit' => Field::integer('Max results', null, 20, 1, 100),
        ];
    }

    /**
     * The widest page, so a busy minute misses nothing.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'include_bots' => $config['include_bots'] ?? false, 'limit' => 100, 'before' => null, 'after' => null];
    }
}
