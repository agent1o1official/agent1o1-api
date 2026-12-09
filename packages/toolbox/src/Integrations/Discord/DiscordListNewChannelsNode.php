<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * "New channel". Reads the server's channels every five minutes and starts a
 * flow for each one it hasn't seen.
 */
#[Node('List New Channels', 'Lists the channels of a server, oldest first. As a trigger it starts the flow for each new channel or category.')]
#[Trigger('Discord: New channel', 'Starts the flow when a channel or category is created in a Discord server. Checks every five minutes.', itemsPath: 'channels')]
class DiscordListNewChannelsNode extends DiscordListChannelsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * Oldest first, so a burst of channels runs in the order they were made.
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        $output = parent::execute($run, $config, $context);
        usort($output['channels'], fn (array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);

        return $output;
    }
}
