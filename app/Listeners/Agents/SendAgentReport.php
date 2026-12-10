<?php

namespace App\Listeners\Agents;

use Agent1o1\Workflows\Events\RunCompleted;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\Triggers\Trigger;
use App\Models\Workspaces\WorkspaceMember;
use App\Notifications\Agents\AgentReportNotification;
use App\Services\Notifications\NotificationDispatcher;

/**
 * Emails a scheduled agent's reply to the people its trigger picked: the
 * "email the report to" half of a scheduled report (`config.email_report`).
 *
 * Only the turn the trigger started is sent, so a reply someone later gets
 * by carrying the conversation on in the app isn't mailed out again. People
 * who have left the workspace since are skipped. A turn that fails is
 * already reported to the trigger's creator (`NotifyOnRunFailure`), so
 * nothing is sent for it here.
 */
class SendAgentReport
{
    /**
     * The most members one report goes to.
     */
    public const int MAX_RECIPIENTS = 50;

    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function handle(RunCompleted $event): void
    {
        $run = Run::of($event->run);

        if ($run->runnable_type !== (new AgentSession)->getMorphClass() || $run->parent_run_id !== null || ! filled($run->output['text'] ?? null)) {
            return;
        }

        $session = AgentSession::query()->find($run->runnable_id);
        $trigger = $session?->trigger_id !== null ? Trigger::query()->find($session->trigger_id) : null;

        if ($trigger === null || $trigger->workspace_id !== $run->workspace_id || ! $this->isTriggeredTurn($session, $trigger, $run)) {
            return;
        }

        $recipients = $this->recipients($trigger);
        $agent = Agent::query()->find($session->agent_id);

        if ($recipients === [] || $agent === null) {
            return;
        }

        $members = $trigger->workspace->users()
            ->whereKey($recipients)
            ->whereNull((new WorkspaceMember)->qualifyColumn('deleted_at'))
            ->get();

        if ($members->isEmpty()) {
            return;
        }

        $this->dispatcher->dispatch($members, new AgentReportNotification($run, $agent, $trigger));
    }

    /**
     * Whether `$run` is the turn the trigger started: the session's first,
     * started as the trigger's type rather than by someone typing.
     */
    private function isTriggeredTurn(AgentSession $session, Trigger $trigger, Run $run): bool
    {
        return $run->trigger_type === $trigger->type->value
            && $session->runs()->where('created_at', '<', $run->created_at)->doesntExist();
    }

    /**
     * The user ids the trigger emails its report to.
     *
     * @return list<string>
     */
    private function recipients(Trigger $trigger): array
    {
        $settings = $trigger->config['email_report'] ?? null;
        $recipients = is_array($settings) && is_array($settings['recipients'] ?? null) ? $settings['recipients'] : [];

        return array_slice(array_values(array_unique(array_filter($recipients, 'is_string'))), 0, self::MAX_RECIPIENTS);
    }
}
