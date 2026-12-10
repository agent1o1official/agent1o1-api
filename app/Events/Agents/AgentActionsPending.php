<?php

namespace App\Events\Agents;

use Agent1o1\Toolbox\Runs\Run;
use App\Models\Agents\AgentAction;
use App\Models\Agents\AgentSession;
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
