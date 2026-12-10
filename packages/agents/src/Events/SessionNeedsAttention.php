<?php

namespace Agent1o1\Agents\Events;

use Agent1o1\Agents\Models\AgentSessionEvaluation;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A graded chat came out below the agent's bar, and its grading asks to tell someone.
 */
class SessionNeedsAttention
{
    use Dispatchable;

    public function __construct(public readonly AgentSessionEvaluation $evaluation) {}
}
