<?php

namespace App\Listeners\Agents;

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Workflows\Events\StepAwaitsApproval;
use App\Models\Agents\AgentAction;

/**
 * An Agent step that stopped on actions needing approval: the waiting actions
 * are tied to the step, so deciding them resumes it (`ResumeAgentNodeJob`).
 */
class TieAgentActionsToStep
{
    public function handle(StepAwaitsApproval $event): void
    {
        $messageId = $event->nodeRun->output['message_id'] ?? null;

        if ($messageId === null) {
            return;
        }

        AgentAction::query()
            ->where('agent_message_id', $messageId)
            ->where('status', AgentActionStatus::Pending)
            ->update(['node_run_id' => $event->nodeRun->id]);
    }
}
