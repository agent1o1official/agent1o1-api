<?php

namespace App\Listeners\Agents;

use Agent1o1\Agents\Events\EvalRegressed;
use Agent1o1\Agents\Events\ReflectionReportReady;
use Agent1o1\Agents\Events\SessionNeedsAttention;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\AgentEvalSuite;
use App\Models\Agents\AgentSessionEvaluation;
use App\Models\Agents\ReflectionRun;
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
        $evaluation = AgentSessionEvaluation::of($event->evaluation);

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($evaluation->workspace),
            new SessionEvaluationNotifyNotification($evaluation),
        );
    }

    public function handleEvalRegressed(EvalRegressed $event): void
    {
        $evalRun = AgentEvalRun::of($event->evalRun);

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins(AgentEvalSuite::of($evalRun->suite)->workspace),
            new EvalRegressionNotification($evalRun),
        );
    }

    public function handleReflectionReportReady(ReflectionReportReady $event): void
    {
        $reflectionRun = ReflectionRun::of($event->reflectionRun);

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins(Agent::of($reflectionRun->agent)->workspace),
            new ReflectionReportNotification($reflectionRun),
        );
    }
}
