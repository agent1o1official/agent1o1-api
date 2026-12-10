<?php

namespace App\Listeners\Triggers;

use Agent1o1\Workflows\Events\PublishingVersion;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Triggers\TriggerNodeSync;

/**
 * The live triggers follow the version going live: see `TriggerNodeSync`.
 */
class SyncTriggersOnPublish
{
    public function __construct(private readonly TriggerNodeSync $sync) {}

    public function handle(PublishingVersion $event): void
    {
        // The app always works with its own workflow model: see `AppModels::useModel()`.
        if (! $event->workflow instanceof Workflow) {
            return;
        }

        $publisher = $event->publisher instanceof User ? $event->publisher : null;

        $this->sync->sync($event->workflow, $event->nodes, $publisher, $event->previousNodes);
    }
}
