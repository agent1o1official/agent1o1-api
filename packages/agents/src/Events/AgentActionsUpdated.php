<?php

namespace Agent1o1\Agents\Events;

use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A conversation's waiting actions changed: approved, rejected, expired or
 * run.
 */
class AgentActionsUpdated
{
    use Dispatchable;

    public function __construct(
        public readonly AgentSession $session,
        public readonly ?Run $run = null,
    ) {}
}
