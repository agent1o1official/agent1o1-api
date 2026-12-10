<?php

namespace App\Events\Runs;

use App\Models\Runs\Run;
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
