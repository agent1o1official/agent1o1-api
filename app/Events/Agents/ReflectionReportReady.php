<?php

namespace App\Events\Agents;

use App\Models\Agents\ReflectionRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A reflection run finished with something to report about its agent.
 */
class ReflectionReportReady
{
    use Dispatchable;

    public function __construct(public readonly ReflectionRun $reflectionRun) {}
}
