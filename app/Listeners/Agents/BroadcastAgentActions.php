<?php

namespace App\Listeners\Agents;

use Agent1o1\Agents\Events\AgentActionsPending;
use Agent1o1\Agents\Events\AgentActionsUpdated;
use App\Events\Agents\AgentActionsChanged;
use App\Events\Agents\AgentActionsRequested;
use App\Models\Agents\AgentAction;
use App\Models\Runs\Run;
use Illuminate\Database\Eloquent\Collection;

/**
 * Turns the agent engine's action events into the app's live updates (and
 * the approvers' notification, which listens to `AgentActionsRequested`).
 */
class BroadcastAgentActions
{
    public function handleAgentActionsPending(AgentActionsPending $event): void
    {
        event(new AgentActionsRequested($event->session, Run::of($event->run), new Collection($event->actions->map(AgentAction::of(...))->all())));
    }

    public function handleAgentActionsUpdated(AgentActionsUpdated $event): void
    {
        event(new AgentActionsChanged($event->session, $event->run === null ? null : Run::of($event->run)));
    }
}
