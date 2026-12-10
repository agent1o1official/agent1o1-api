<?php

namespace Agent1o1\Toolbox\Runs;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * The engine changed a run's status with a single conditional query, which
 * skips the model's own events, so anyone watching the run hears it here.
 */
class RunStatusUpdated
{
    use Dispatchable;

    public function __construct(public readonly Run $run) {}
}
