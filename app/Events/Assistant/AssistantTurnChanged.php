<?php

namespace App\Events\Assistant;

use App\Broadcasting\Channels;
use App\Broadcasting\StreamEvent;
use App\Models\Assistant\AssistantTurn;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * A turn moved: started, paused for approvals, finished, failed or was
 * cancelled. The frontend refetches the transcript on anything final.
 */
class AssistantTurnChanged extends StreamEvent
{
    public function __construct(public AssistantTurn $turn) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::assistantSession($this->turn->session))];
    }

    public function broadcastAs(): string
    {
        return 'turn.changed';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'turn' => [
                'id' => $this->turn->id,
                'assistant_session_id' => $this->turn->assistant_session_id,
                'status' => $this->turn->status->value,
                'user_message_id' => $this->turn->user_message_id,
                'assistant_message_id' => $this->turn->assistant_message_id,
                'error' => $this->turn->error,
                'error_code' => $this->turn->error_code?->value,
            ],
        ];
    }
}
