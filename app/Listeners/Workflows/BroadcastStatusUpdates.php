<?php

namespace App\Listeners\Workflows;

use Agent1o1\Workflows\Events\NodeRunStatusUpdated;
use Agent1o1\Workflows\Events\RunStatusUpdated;
use App\Events\Runs\NodeRunStateChanged;
use App\Events\Runs\RunStateChanged;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;

/**
 * Broadcasts a status change the engine made without the model's own events,
 * the way `RunObserver` and `NodeRunObserver` broadcast every other one.
 */
class BroadcastStatusUpdates
{
    public function handleRunStatusUpdated(RunStatusUpdated $event): void
    {
        RunStateChanged::dispatch(Run::of($event->run));
    }

    public function handleNodeRunStatusUpdated(NodeRunStatusUpdated $event): void
    {
        NodeRunStateChanged::dispatch(NodeRun::of($event->nodeRun));
    }
}
