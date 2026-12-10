<?php

namespace App\Listeners\Agents;

use App\Events\Agents\EvalRegressed;
use App\Events\Agents\ReflectionReportReady;
use App\Events\Agents\SessionNeedsAttention;
use App\Notifications\Agents\EvalRegressionNotification;
use App\Notifications\Agents\ReflectionReportNotification;
use App\Notifications\Agents\SessionEvaluationNotifyNotification;
use App\Services\Notifications\NotificationDispatcher;

/**
 * Tells a workspace's owners and admins what its agents' evals, gradings
 * and reflections found. Which channels each one hears it on is up to their
 * own notification preferences (`AppNotification::via()`).
 */
class NotifyAgentFindings
{
    public function __construct(private readonly NotificationDispatcher $notifications) {}

    public function handleSessionNeedsAttention(SessionNeedsAttention $event): void
    {
        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($event->evaluation->workspace),
            new SessionEvaluationNotifyNotification($event->evaluation),
        );
    }

    public function handleEvalRegressed(EvalRegressed $event): void
    {
        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($event->evalRun->suite->workspace),
            new EvalRegressionNotification($event->evalRun),
        );
    }

    public function handleReflectionReportReady(ReflectionReportReady $event): void
    {
        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($event->reflectionRun->agent->workspace),
            new ReflectionReportNotification($event->reflectionRun),
        );
    }
}
