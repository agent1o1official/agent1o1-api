<?php

namespace App\Notifications\Workspace;

use Agent1o1\Workflows\Models\WorkflowApproval;
use App\Enums\Notifications\NotificationType;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;

class RunApprovalRequestedNotification extends AppNotification
{
    public function __construct(Workspace $workspace, Run $run, NodeRun $nodeRun, WorkflowApproval $approval)
    {
        parent::__construct(
            workspace: $workspace,
            type: NotificationType::RunApprovalRequested,
            title: "Approval needed in {$workspace->name}",
            body: "Workflow run {$run->id} is waiting for approval at {$nodeRun->key}.",
            data: [
                'run_id' => $run->id,
                'node_run_id' => $nodeRun->id,
                'node_key' => $nodeRun->key,
                'approval_id' => $approval->id,
            ],
        );
    }

    /**
     * One approval is asked for once.
     */
    public function idempotencyKey(): ?string
    {
        return 'run-approval:'.$this->data['approval_id'];
    }
}
