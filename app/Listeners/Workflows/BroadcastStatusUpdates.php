<?php

namespace App\Listeners\Workflows;

use App\Events\Runs\NodeRunStateChanged;
use App\Events\Runs\NodeRunStatusUpdated;
use App\Events\Runs\RunStateChanged;
use App\Events\Runs\RunStatusUpdated;

/**
 * Broadcasts a status change the engine made without the model's own events,
 * the way `RunObserver` and `NodeRunObserver` broadcast every other one.
 */
class BroadcastStatusUpdates
{
    public function handleRunStatusUpdated(RunStatusUpdated $event): void
    {
        RunStateChanged::dispatch($event->run);
    }

    public function handleNodeRunStatusUpdated(NodeRunStatusUpdated $event): void
    {
        NodeRunStateChanged::dispatch($event->nodeRun);
    }
}
