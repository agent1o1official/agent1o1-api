<?php

namespace App\Events\Runs;

use App\Models\Runs\NodeRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The engine changed a step's status with a single conditional query, which
 * skips the model's own events, so anyone watching the run hears it here.
 */
class NodeRunStatusUpdated
{
    use Dispatchable;

    public function __construct(public readonly NodeRun $nodeRun) {}
}
