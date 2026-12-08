<?php

namespace App\Events\Assistant;

use App\Broadcasting\Channels;
use App\Broadcasting\StreamEvent;
use App\Models\Assistant\AssistantTurn;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * A chunk of the reply as the model writes it. Batched by `TurnRunner` so a
 * long reply is a handful of messages, not one per token.
 */
class AssistantTurnDelta extends StreamEvent
{
    public function __construct(public AssistantTurn $turn, public string $text) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::assistantSession($this->turn->session))];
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
        return ['turn_id' => $this->turn->id, 'text' => $this->text];
    }
}
