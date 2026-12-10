<?php

namespace Agent1o1\Agents\Events;

use Agent1o1\Agents\Models\AgentEvalRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An eval run started by a change to its agent passed fewer cases than the run before.
 */
class EvalRegressed
{
    use Dispatchable;

    public function __construct(public readonly AgentEvalRun $evalRun) {}
}
