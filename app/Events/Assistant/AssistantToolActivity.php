<?php

namespace App\Events\Assistant;

use App\Broadcasting\Channels;
use App\Broadcasting\StreamEvent;
use App\Models\Assistant\AssistantTurn;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * The assistant started or finished a tool call: shown live as "Searching
 * the web…". Carries the tool's name only; arguments and results can be
 * large and stay in the stored reply.
 */
class AssistantToolActivity extends StreamEvent
{
    public const string STARTED = 'started';

    public const string FINISHED = 'finished';

    public function __construct(
        public AssistantTurn $turn,
        public string $toolCallId,
        public string $tool,
        public string $phase,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::assistantSession($this->turn->session))];
    }

    public function broadcastAs(): string
    {
        return 'turn.tool';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'turn_id' => $this->turn->id,
            'tool_call_id' => $this->toolCallId,
            'tool' => $this->tool,
            'phase' => $this->phase,
        ];
    }
}
