<?php

namespace App\Services\Triggers;

use Agent1o1\Agents\Actions\CreateAgentSessionAction;
use Agent1o1\Agents\Actions\SendAgentMessageAction;
use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\TemplateResolver;
use App\Contracts\Triggers\RunStarter;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\Triggers\Trigger;
use App\Models\Workflows\Workflow;
use App\Services\Agents\AgentFollowUps;
use App\Services\Channels\TriggerChannelPosts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Starts a trigger's workflow or agent.
 *
 * A workflow is started through StartWorkflowRunAction, exactly as the API
 * does, at the trigger's own node. An agent gets a fresh session and one
 * message. Both end in a `runs` row, which the event then points at.
 *
 * Every method reaches the target through targetFor(), so a deleted, missing
 * or other-workspace target is "not runnable" in one place.
 */
class TargetRunStarter implements RunStarter
{
    public function __construct(
        private readonly StartWorkflowRunAction $startWorkflowRun,
        private readonly CreateAgentSessionAction $createAgentSession,
        private readonly SendAgentMessageAction $sendAgentMessage,
        private readonly TemplateResolver $templates,
        private readonly AgentFollowUps $followUps,
        private readonly TriggerChannelPosts $channelPosts,
    ) {}

    /**
     * Whether the target exists in the trigger's workspace and, for a
     * workflow, is published.
     */
    public function canRun(Trigger $trigger): bool
    {
        $target = $this->targetFor($trigger);

        return match (true) {
            // An unpublished workflow has no version to run. Refusing here lets
            // intake record a skipped event instead of a failed start.
            $target instanceof Workflow => $target->isPublished(),
            $target instanceof Agent => true,
            default => false,
        };
    }

    /**
     * Whether the target has a run that hasn't finished.
     */
    public function isAlreadyRunning(Trigger $trigger): bool
    {
        return $this->runsFor($trigger)?->whereIn('status', RunStatus::inFlight())->exists() ?? false;
    }

    /**
     * Pending and running runs of the target.
     */
    public function activeRuns(Trigger $trigger): int
    {
        return $this->runsFor($trigger)?->whereIn('status', [RunStatus::Pending, RunStatus::Running])->count() ?? 0;
    }

    /**
     * Every run of the trigger's target, or null when it has none to run.
     *
     * @return Builder<Run>|null
     */
    private function runsFor(Trigger $trigger): ?Builder
    {
        $target = $this->targetFor($trigger);

        return match (true) {
            $target instanceof Workflow => Run::query()->where('workflow_id', $target->id),
            $target instanceof Agent => Run::query()
                ->where('runnable_type', (new AgentSession)->getMorphClass())
                ->whereIn('runnable_id', $target->sessions()->select('id')),
            default => null,
        };
    }

    /**
     * Start the target and return the run's id.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws RuntimeException when the target disappeared after intake
     */
    public function start(Trigger $trigger, array $payload): string
    {
        $target = $this->targetFor($trigger);

        return match (true) {
            $target instanceof Workflow => $this->startWorkflow($trigger, $target, $payload),
            $target instanceof Agent => $this->startAgent($trigger, $target, $payload),
            // Only if the target was deleted after intake. Throwing hands it to
            // FireTriggerEvent's retries and breaker, like any other failure.
            default => throw new RuntimeException("Trigger {$trigger->id} has no runnable target."),
        };
    }

    /**
     * Run the workflow's published version, starting at the trigger's node.
     *
     * @param  array<string, mixed>  $payload
     */
    private function startWorkflow(Trigger $trigger, Workflow $workflow, array $payload): string
    {
        return $this->startWorkflowRun->execute(
            $workflow,
            $payload,
            // The trigger's creator stands in for the person who ran it: run
            // history and per-user skills attribute the run to them. Someone
            // who has left the workspace is replaced by its owner.
            $trigger->actingUser(),
            $trigger->type->value,
            entryNodeKey: $trigger->trigger_node_key,
        )->id;
    }

    /**
     * Start the agent in a fresh session with one message.
     *
     * A new session per event, so one event's conversation never leaks into
     * the next one's context. With `config.post_to`, the reply is posted on
     * that channel too: see `TriggerChannelPosts`. With `config.email_report`,
     * it is emailed to the people picked: see `SendAgentReport`.
     *
     * @param  array<string, mixed>  $payload
     */
    private function startAgent(Trigger $trigger, Agent $agent, array $payload): string
    {
        if (AgentFollowUps::isFollowUp($trigger)) {
            return $this->continueFollowUp($trigger, $agent, $payload);
        }

        $session = $this->createAgentSession->execute(
            $agent,
            $trigger->actingUser(),
            "{$trigger->type->value} trigger #{$trigger->id}",
        );

        // A trigger can run the agent in a different mode than chat, usually
        // stricter, since nobody is watching a triggered turn.
        $session->forceFill([
            // Who started it: a scheduled report emails its reply to the
            // trigger's recipients when the turn completes (`SendAgentReport`).
            'trigger_id' => $trigger->id,
            'autonomy_mode' => AutonomyMode::tryFrom((string) ($trigger->config['autonomy_mode'] ?? '')),
            'test_mode' => isset($trigger->config['test_mode']) ? (bool) $trigger->config['test_mode'] : null,
        ])->save();

        // Posting its reply on a channel ("…and post it to #ops"): the turn
        // is that channel's conversation, run from the queue like one.
        $destination = $this->channelPosts->destinationFor($trigger, $agent);

        if ($destination !== null) {
            return $this->channelPosts->start($trigger, AgentSession::of($session), $destination, $this->messageFor($trigger, $payload))->id;
        }

        $this->sendAgentMessage->execute($session, $this->messageFor($trigger, $payload), $trigger->type->value);

        // One run per turn, and this new session has exactly one turn.
        return $session->runs()->latest('id')->value('id')
            ?? throw new RuntimeException("Agent session {$session->id} produced no run.");
    }

    /**
     * A follow-up the agent scheduled itself (`AgentFollowUps`) carries on
     * the conversation it was set in, in that conversation's own mode, so
     * the result lands where the person asked for it and the agent has the
     * context it scheduled the work with. If that conversation is gone, it
     * runs in a fresh one instead, like any other trigger.
     *
     * @param  array<string, mixed>  $payload
     */
    private function continueFollowUp(Trigger $trigger, Agent $agent, array $payload): string
    {
        $followUp = $trigger->config['follow_up'];

        // Only the conversation of the person the follow-up was set for: it
        // carries on their chat, so it must never post into someone else's.
        $session = AgentSession::query()
            ->where('agent_id', $agent->id)
            ->where('workspace_id', $trigger->workspace_id)
            ->whereNull('parent_session_id')
            ->when($trigger->created_by === null, fn ($query) => $query->whereNull('user_id'), fn ($query) => $query->where('user_id', $trigger->created_by))
            ->find($followUp['agent_session_id'] ?? null)
            ?? $this->createAgentSession->execute($agent, $trigger->actingUser(), (string) ($followUp['title'] ?? 'Follow-up'));

        $origin = [
            'type' => 'follow_up',
            'trigger_id' => $trigger->id,
            'title' => $followUp['title'] ?? null,
            'scheduled_for' => $payload['scheduled_at'] ?? null,
        ];

        $reply = $this->sendAgentMessage->execute($session, $this->followUps->messageFor($trigger), $trigger->type->value, origin: $origin);

        return $session->runs()->where('output->message_id', $reply->id)->value('id')
            ?? $session->runs()->latest('id')->value('id')
            ?? throw new RuntimeException("Agent session {$session->id} produced no run.");
    }

    /**
     * The message the agent is sent.
     *
     * The trigger's `config.message` templated against the payload
     * ("Triage: {{ payload.issue.title }}"), or without one the raw payload
     * as JSON, for the agent's own instructions to interpret.
     *
     * @param  array<string, mixed>  $payload
     */
    private function messageFor(Trigger $trigger, array $payload): string
    {
        $message = $this->templates->resolve(
            $trigger->config['message'] ?? null,
            ['payload' => $payload, 'trigger' => ['id' => $trigger->id, 'type' => $trigger->type->value]],
        );

        if (is_string($message) && trim($message) !== '') {
            return $message;
        }

        return $payload === []
            ? "The {$trigger->type->value} trigger fired with no payload."
            : json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    /**
     * The trigger's target, or null when it can't run at all: deleted, never
     * existed, or in a different workspace from the trigger (the tenancy
     * check).
     */
    private function targetFor(Trigger $trigger): ?Model
    {
        $target = $trigger->target;

        if ($target === null || $target->getAttribute('workspace_id') !== $trigger->workspace_id) {
            return null;
        }

        return $target;
    }
}
