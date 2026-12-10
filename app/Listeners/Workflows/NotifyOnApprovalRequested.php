<?php

namespace App\Listeners\Workflows;

use App\Events\Runs\ApprovalRequested;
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
        $workspace = $event->run->workspace;

        $this->dispatcher->dispatch(
            $this->dispatcher->ownersAndAdmins($workspace),
            new RunApprovalRequestedNotification($workspace, $event->run, $event->nodeRun, $event->approval),
        );
    }
}
