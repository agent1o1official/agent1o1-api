<?php

namespace App\Services\Agents\Approvals;

use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Agents\Models\WorkspaceAgentPolicy;
use Agent1o1\Toolbox\Runs\Run;

/**
 * Where a tool call is being made from, as far as approvals care: which
 * agent, in which conversation and run, under which mode, and whether this
 * context can wait for a person at all.
 *
 * `$canPause` is false for a stateless call (`AgentRunner::ask()`, used by
 * evals): there is no conversation to resume, so a call that would ask is
 * simulated instead of left hanging.
 */
final readonly class ActionContext
{
    public function __construct(
        public Agent $agent,
        public Run $run,
        public ?AgentSession $session,
        public AutonomyMode $mode,
        public bool $testMode,
        public bool $canPause,
        public WorkspaceAgentPolicy $policy,
    ) {}
}
