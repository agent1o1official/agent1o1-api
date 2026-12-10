<?php

namespace App\Listeners\Agents;

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Workflows\Events\RunCancelling;
use App\Models\Agents\AgentAction;

/**
 * An agent action still waiting on a person must not be approvable, and run,
 * after its run has been stopped.
 */
class CancelWaitingAgentActions
{
    public function handle(RunCancelling $event): void
    {
        AgentAction::query()
            ->where('run_id', $event->run->id)
            ->where('status', AgentActionStatus::Pending)
            ->update([
                'status' => AgentActionStatus::Cancelled,
                'decided_at' => now(),
                'decision_note' => 'The run was cancelled.',
                'updated_at' => now(),
            ]);
    }
}
