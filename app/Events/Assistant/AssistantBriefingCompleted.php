<?php

namespace App\Events\Assistant;

use App\Broadcasting\Channels;
use App\Broadcasting\SignalEvent;
use App\Models\Assistant\AssistantBriefingRun;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * A report finished (or failed): the owner's open home screen refreshes
 * its Daily and Situations tabs. Sent on the assistant's owner-only channel.
 */
class AssistantBriefingCompleted extends SignalEvent
{
    public function __construct(public AssistantBriefingRun $run) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::assistant($this->run->config->assistant))];
    }

    public function broadcastAs(): string
    {
        return 'assistant.briefing';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return ['run_id' => $this->run->id, 'status' => $this->run->status->value];
    }
}
