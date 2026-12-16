<?php

namespace App\Services\Workflows\Engine;

use App\Models\Runs\Run;
use App\Models\Workflows\Workflow;

/**
 * Stops workflows that run workflows from going on without end: one that
 * leads back to a workflow already running it, or a chain nested too deep.
 * Nothing at publish time prevents either, and every level spends credits.
 */
class RunNesting
{
    public const int MAX_DEPTH = 10;

    /**
     * Why the run can't start this workflow inside itself, or null when it can.
     */
    public function problem(Run $run, Workflow $child): ?string
    {
        $ancestor = $run;

        for ($depth = 1; $ancestor !== null; $depth++) {
            if ($ancestor->workflow_id === $child->id) {
                return 'This step would run a workflow that is already running it, without end.';
            }

            if ($depth >= self::MAX_DEPTH) {
                return 'Workflows can run inside each other up to '.self::MAX_DEPTH.' deep.';
            }

            $ancestor = $ancestor->parent_run_id === null ? null : Run::find($ancestor->parent_run_id);
        }

        return null;
    }
}
