<?php

namespace Agent1o1\Workflows\Events;

use Agent1o1\Workflows\Models\NodeRun;
use Agent1o1\Workflows\Models\Run;
use Agent1o1\Workflows\Models\WorkflowApproval;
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
