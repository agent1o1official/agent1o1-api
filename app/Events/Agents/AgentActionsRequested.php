<?php

namespace App\Events\Agents;

use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use App\Models\Agents\AgentAction;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Collection;

/**
 * A turn paused on actions that need a person: broadcast to the
 * conversation so an open chat shows the approval cards, and picked up by
 * `NotifyAgentActionApprovers` for everyone else. Like `AgentMessageCreated`,
 * it only says which actions are waiting; a listener fetches them.
 */
class AgentActionsRequested extends StateEvent
{
    /**
     * @param  Collection<int, AgentAction>  $actions
     */
    public function __construct(
        public readonly AgentSession $session,
        public readonly Run $run,
        public readonly Collection $actions,
    ) {
        parent::__construct();
    }

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::agentSession($this->session))];
    }

    public function broadcastAs(): string
    {
        return 'agent.actions.requested';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'agent_session_id' => $this->session->id,
            'run_id' => $this->run->id,
            'action_ids' => $this->actions->modelKeys(),
        ];
    }
}
