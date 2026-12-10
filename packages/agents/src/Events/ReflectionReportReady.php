<?php

namespace Agent1o1\Agents\Events;

use Agent1o1\Agents\Models\ReflectionRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A reflection run finished with something to report about its agent.
 */
class ReflectionReportReady
{
    use Dispatchable;

    public function __construct(public readonly ReflectionRun $reflectionRun) {}
}
