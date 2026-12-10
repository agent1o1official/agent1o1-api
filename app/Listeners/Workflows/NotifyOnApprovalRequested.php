<?php

namespace App\Listeners\Workflows;

use Agent1o1\Workflows\Events\ApprovalRequested;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Notifications\Workspace\RunApprovalRequestedNotification;
use App\Services\Notifications\NotificationDispatcher;

/**
 * Asks the workspace's owners and admins to decide on a step waiting for
 * approval.
 */
class NotifyOnApprovalRequested
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function handle(ApprovalRequested $event): void
    {
        $run = Run::of($event->run);
        $workspace = $run->workspace;

        $this->dispatcher->dispatch(
            $this->dispatcher->ownersAndAdmins($workspace),
            new RunApprovalRequestedNotification($workspace, $run, NodeRun::of($event->nodeRun), $event->approval),
        );
    }
}
