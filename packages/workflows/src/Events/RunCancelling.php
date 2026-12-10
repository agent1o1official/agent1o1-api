<?php

namespace Agent1o1\Workflows\Events;

use Agent1o1\Workflows\Models\Run;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A run is being cancelled. Dispatched inside the cancellation's transaction,
 * so a listener's changes are saved, or rolled back, with it.
 */
class RunCancelling
{
    use Dispatchable;

    public function __construct(public readonly Run $run) {}
}
