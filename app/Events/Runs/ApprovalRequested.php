<?php

namespace App\Events\Runs;

use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Workflows\WorkflowApproval;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A run stopped at a Human Approval step and waits for someone to decide.
 */
class ApprovalRequested
{
    use Dispatchable;

    public function __construct(
        public readonly Run $run,
        public readonly NodeRun $nodeRun,
        public readonly WorkflowApproval $approval,
    ) {}
}
