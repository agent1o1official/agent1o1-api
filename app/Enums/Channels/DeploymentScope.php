<?php

namespace App\Enums\Channels;

use Agent1o1\Agents\Enums\Channel;

/**
 * Where on a connection a deployed agent answers. Routing prefers the most
 * specific: an agent named in the message, then the agent already in the
 * thread, then the channel's agent, then the default.
 */
enum DeploymentScope: string
{
    /** Answers wherever nothing more specific is set. One per connection. */
    case Default = 'default';

    /** Owns one channel (`external_ref` is its id). One agent per channel. */
    case Channel = 'channel';

    /** Only reachable by name: `ask <agent> …`. */
    case Available = 'available';
}
