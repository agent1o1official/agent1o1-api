<?php

namespace App\Contracts\Workflows;

use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use Closure;

/**
 * What a workflow run may spend. Credits and plans belong to the app's
 * billing: the engine asks before a run starts, before each step, and lets
 * the app hold what a step is about to spend while it runs.
 */
interface RunBudget
{
    /**
     * Throws when the workspace may not start a workflow run now.
     */
    public function ensureCanStart(string $workspaceId): void;

    /**
     * Throws when the run has used up what it may spend, before its next step.
     */
    public function ensureWithinBudget(Run $run): void;

    /**
     * Runs the step, holding what it is expected to spend while it runs.
     *
     * @param  Closure(): void  $step
     */
    public function whileStepRuns(NodeRun $nodeRun, Closure $step): void;
}
