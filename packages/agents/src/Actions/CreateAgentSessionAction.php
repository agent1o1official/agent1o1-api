<?php

namespace Agent1o1\Agents\Actions;

use Agent1o1\Agents\AgentVersioner;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\AgentSession;
use Illuminate\Contracts\Auth\Authenticatable;

class CreateAgentSessionAction
{
    public function __construct(private readonly AgentVersioner $versioner) {}

    /**
     * The session is pinned to the agent's current version at creation, so
     * every turn of this conversation runs the behavior it started with:
     * see `AgentSession::pinnedAgent()`.
     *
     * @param  Authenticatable|string|null  $user  the member it is for, or their id; none for a visitor
     */
    public function execute(Agent $agent, Authenticatable|string|null $user = null, ?string $title = null): AgentSession
    {
        return $agent->sessions()->create([
            'workspace_id' => $agent->workspace_id,
            'agent_version_id' => $this->versioner->currentVersion($agent)->id,
            'user_id' => $user instanceof Authenticatable ? $user->getAuthIdentifier() : $user,
            'title' => $title,
        ]);
    }
}
