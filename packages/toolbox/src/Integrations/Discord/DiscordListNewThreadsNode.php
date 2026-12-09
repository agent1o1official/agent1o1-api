<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;

/**
 * "New thread". Discord pushes thread creation only over the gateway, so this
 * reads the server's active threads every two minutes. A thread made and
 * archived again between two reads is not seen.
 */
#[Node('List New Threads', 'Lists the active threads of a server, newest first. As a trigger it starts the flow for each new thread (and forum post).')]
#[Trigger('Discord: New thread', 'Starts the flow when a thread or forum post is created in a Discord server. Checks every two minutes.', itemsPath: 'threads', pollMinutes: 2, newestFirst: true)]
class DiscordListNewThreadsNode extends DiscordListActiveThreadsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;
}
