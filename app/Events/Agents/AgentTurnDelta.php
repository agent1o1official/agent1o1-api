<?php

namespace App\Events\Agents;

use Agent1o1\Toolbox\Runs\Run;
use App\Broadcasting\Channels;
use App\Broadcasting\StreamEvent;
use App\Models\Agents\AgentSession;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * A chunk of the reply as the model writes it. Batched by
 * `AgentTurnBroadcaster` so a long reply is a handful of messages, not one
 * per token, and each stays far below Reverb's 10 KB event limit.
 */
class AgentTurnDelta extends StreamEvent
{
    public function __construct(
        public readonly AgentSession $session,
        public readonly Run $run,
        public readonly string $text,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::agentSession($this->session))];
    }

    public function broadcastAs(): string
    {
        return 'turn.delta';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return ['run_id' => $this->run->id, 'text' => $this->text];
    }
}
