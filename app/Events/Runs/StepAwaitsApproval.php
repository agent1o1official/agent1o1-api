<?php

namespace App\Events\Runs;

use App\Models\Runs\NodeRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A step stopped to wait for an approval outside the run, with what its node
 * needs to carry on kept as its output.
 */
class StepAwaitsApproval
{
    use Dispatchable;

    public function __construct(public readonly NodeRun $nodeRun) {}
}
