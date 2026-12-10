<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use App\Services\Agents\Approvals\ActionContext;
use App\Services\Agents\Approvals\ActionGate;
use App\Services\Agents\Approvals\ActionGuard;
use App\Services\Agents\Approvals\PlanTracker;

/**
 * Everything a `ToolGroup` decides its tools from, for one turn: who runs
 * it, where, and under which approvals (`ActionContext`). Built once per
 * `ToolRegistry::toolsFor()` call, so every group sees the same answers.
 */
final readonly class ToolScope
{
    /** The `runs.trigger_type` of a turn a person typed in the chat. */
    public const string CHAT_TRIGGER_TYPE = 'manual';

    public function __construct(
        public Agent $agent,
        public Run $run,
        public ?AgentSession $session,
        public ActionContext $context,
        public bool $canPause,
        public bool $simulateActions,
        private ActionGate $gate,
        private PlanTracker $plans,
    ) {}

    /**
     * The guard that puts a tool that can change something behind this
     * turn's approvals (see `Approvals\ActionGate`).
     *
     * @param  array<string, mixed>|null  $policy
     */
    public function guard(string $toolName, ActionToolKind $kind, ?array $policy = null): ActionGuard
    {
        return new ActionGuard($this->gate, $this->plans, $this->context, $toolName, $kind, $policy);
    }

    /**
     * A turn of a conversation of its own (`$run` is that conversation's
     * turn), not a subagent's and not an Agent node's inside a workflow run.
     * Only such a conversation can be continued later by a follow-up or
     * read along by the person a question is for.
     *
     * @phpstan-assert-if-true AgentSession $this->session
     */
    public function isTopLevelConversationTurn(): bool
    {
        return $this->session !== null
            && $this->session->parent_session_id === null
            && $this->run->runnable_type === $this->session->getMorphClass()
            && $this->run->runnable_id === $this->session->id;
    }

    /**
     * A turn a person typed in the chat of a top-level conversation that
     * can pause: someone is reading along and can answer. A triggered,
     * scheduled, API or workflow turn has nobody watching it, a subagent's
     * conversation is read by its parent agent, and an eval or embedded
     * call has no conversation to resume.
     */
    public function hasPersonReadingAlong(): bool
    {
        return $this->canPause
            && ! $this->simulateActions
            && $this->isTopLevelConversationTurn()
            && $this->run->trigger_type === self::CHAT_TRIGGER_TYPE;
    }

    /**
     * A turn for a stranger on the agent's public page, or a subagent's
     * turn under one. A visitor has no member behind them, so what they'd
     * remember or forget is the whole workspace's, and the conversations
     * nobody owns are other visitors': neither is theirs to reach.
     */
    public function isVisitorTurn(): bool
    {
        $session = $this->session;

        for ($depth = 0; $session !== null && $depth < 10; $depth++) {
            if ($session->origin === Channel::Hosted) {
                return true;
            }

            $session = $session->parentSession;
        }

        return false;
    }
}
