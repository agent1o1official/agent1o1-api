<?php

namespace App\Events\Agents;

use App\Models\Agents\AgentSessionEvaluation;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A graded chat came out below the agent's bar, and its grading asks to tell someone.
 */
class SessionNeedsAttention
{
    use Dispatchable;

    public function __construct(public readonly AgentSessionEvaluation $evaluation) {}
}
