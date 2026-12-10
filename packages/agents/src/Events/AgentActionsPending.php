<?php

namespace Agent1o1\Agents\Events;

use Agent1o1\Agents\Models\AgentAction;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Collection;

/**
 * An agent's turn stopped on actions waiting for someone to approve them.
 */
class AgentActionsPending
{
    use Dispatchable;

    /**
     * @param  Collection<int, AgentAction>  $actions
     */
    public function __construct(
        public readonly AgentSession $session,
        public readonly Run $run,
        public readonly Collection $actions,
    ) {}
}
