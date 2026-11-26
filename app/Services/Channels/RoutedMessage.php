<?php

namespace App\Services\Channels;

use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Support\Collection;

/**
 * Where `DeploymentRouter` sent a message: to a deployed agent (`Routed`),
 * or why not.
 */
final readonly class RoutedMessage
{
    public const string ROUTED = 'routed';

    /** Nothing more specific is set here: ask which agent. */
    public const string CHOOSE = 'choose';

    /** No agent is deployed on this connection at all. */
    public const string NO_AGENTS = 'no_agents';

    /** The thread's agent is no longer deployed here. */
    public const string UNAVAILABLE = 'unavailable';

    /** The thread is with one agent and the message named another. */
    public const string THREAD_TAKEN = 'thread_taken';

    /** Agents are deployed here, but the platform has paused the channel for them. */
    public const string PAUSED = 'paused';

    /** A DM that isn't for an agent: it stays with the assistant. */
    public const string NOT_FOR_AGENTS = 'not_for_agents';

    /**
     * @param  Collection<int, ChannelDeployment>  $choices
     */
    public function __construct(
        public string $outcome,
        public string $text,
        public ?ChannelDeployment $deployment = null,
        public ?ChannelConversation $conversation = null,
        public Collection $choices = new Collection,
    ) {}

    public function isRouted(): bool
    {
        return $this->outcome === self::ROUTED;
    }
}
