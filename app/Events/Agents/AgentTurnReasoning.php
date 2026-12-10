<?php

namespace App\Events\Agents;

use Agent1o1\Toolbox\Runs\Run;
use App\Broadcasting\Channels;
use App\Broadcasting\StreamEvent;
use App\Models\Agents\AgentSession;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * A chunk of the model's reasoning, for the chat to show live while the
 * model thinks. Batched by `AgentTurnBroadcaster` like `AgentTurnDelta`.
 *
 * This is the live view: the finished reasoning is kept on the reply
 * (`AgentMessage::$reasoning`) and comes back with the stored message, so a
 * reconnecting client reads it from there. Channels such as email or Slack
 * never see it.
 */
class AgentTurnReasoning extends StreamEvent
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
        return 'turn.reasoning';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return ['run_id' => $this->run->id, 'text' => $this->text];
    }
}
