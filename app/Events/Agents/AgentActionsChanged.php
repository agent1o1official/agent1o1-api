<?php

namespace App\Events\Agents;

use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Actions in a conversation were decided, expired, cancelled or settled,
 * so an approval card open in another tab (or another person's inbox) can
 * refresh rather than offer a decision that's already been made.
 */
class AgentActionsChanged extends StateEvent
{
    public function __construct(
        public readonly AgentSession $session,
        public readonly ?Run $run = null,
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
        return 'agent.actions.changed';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'agent_session_id' => $this->session->id,
            'run_id' => $this->run?->id,
        ];
    }
}
