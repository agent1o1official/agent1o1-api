<?php

namespace App\Services\Agents;

use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Toolbox\Runs\Run;
use App\Ai\Tools\Workspace\SubmitPlanTool;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Services\Agents\Approvals\ActionGate;
use App\Services\Agents\Approvals\AutonomyResolver;
use App\Services\Agents\Approvals\PlanTracker;
use App\Services\Agents\Tools\ConnectedTools;
use App\Services\Agents\Tools\ConversationTools;
use App\Services\Agents\Tools\FollowUpTools;
use App\Services\Agents\Tools\HistoryTools;
use App\Services\Agents\Tools\KnowledgeTools;
use App\Services\Agents\Tools\MemoryTools;
use App\Services\Agents\Tools\QuestionTools;
use App\Services\Agents\Tools\SelfUpdateTools;
use App\Services\Agents\Tools\SkillTools;
use App\Services\Agents\Tools\SubagentTools;
use App\Services\Agents\Tools\ToolGroup;
use App\Services\Agents\Tools\ToolScope;
use App\Services\Agents\Tools\WebTools;
use Laravel\Ai\Contracts\Tool;

/**
 * Builds the actual `Laravel\Ai` tool list handed to the model at agent-run
 * time: every `ToolGroup` in `Tools\`, asked in a fixed order with the same
 * `ToolScope`, each deciding for itself whether its tools apply to this
 * turn. See docs/AGENTS_PLAN.md's "Models & tool binding" and
 * "Knowledge / RAG" sections.
 *
 * Every tool that can change something (attached nodes and workflows, the
 * agent's own instruction and skill editing, scheduling a follow-up) is put
 * behind an `ActionGuard` for this turn's `ActionContext` by its group, so
 * the agent's autonomy mode, tool rules and the workspace guardrails decide
 * each call (see `Approvals\ActionGate`). `$canPause` is false for a
 * stateless call with no conversation to resume. In Plan mode the agent also
 * gets `SubmitPlanTool`, listing exactly those guarded tools.
 */
class ToolRegistry
{
    /** The `runs.trigger_type` of a turn a person typed in the chat. */
    public const string CHAT_TRIGGER_TYPE = ToolScope::CHAT_TRIGGER_TYPE;

    /**
     * The groups asked before the plan tool, in the order the model sees
     * their tools.
     *
     * @var list<ToolGroup>
     */
    private readonly array $groups;

    public function __construct(
        ConnectedTools $connected,
        KnowledgeTools $knowledge,
        SkillTools $skills,
        MemoryTools $memory,
        ConversationTools $conversation,
        SelfUpdateTools $selfUpdate,
        SubagentTools $subagents,
        FollowUpTools $followUps,
        HistoryTools $history,
        QuestionTools $questions,
        private readonly WebTools $web,
        private readonly AutonomyResolver $autonomy,
        private readonly ActionGate $gate,
        private readonly PlanTracker $plans,
    ) {
        $this->groups = [$connected, $knowledge, $skills, $memory, $conversation, $selfUpdate, $subagents, $followUps, $history, $questions];
    }

    /**
     * @return array<int, Tool|object>
     */
    public function toolsFor(Agent $agent, Run $run, ?AgentSession $session = null, bool $canPause = true, bool $simulateActions = false): array
    {
        $session ??= $run->runnable instanceof AgentSession ? $run->runnable : null;

        $scope = new ToolScope(
            $agent,
            $run,
            $session,
            $this->autonomy->contextFor($agent, $run, $session, $canPause, $simulateActions),
            $canPause,
            $simulateActions,
            $this->gate,
            $this->plans,
        );

        $tools = array_merge(...array_map(fn (ToolGroup $group): array => $group->tools($scope), $this->groups));

        return [...$tools, ...$this->planTools($scope, $tools), ...$this->web->tools($scope)];
    }

    /**
     * `SubmitPlanTool` in Plan mode, listing the tools this turn put behind
     * an `ActionGuard`: the ones a plan is made of. A turn with nothing
     * gated has nothing to plan.
     *
     * @param  array<int, Tool|object>  $tools
     * @return array<int, SubmitPlanTool>
     */
    private function planTools(ToolScope $scope, array $tools): array
    {
        $gated = array_values(array_filter($tools, fn (object $tool): bool => method_exists($tool, 'actionGuard') && $tool->actionGuard() !== null));

        if ($scope->context->mode !== AutonomyMode::Plan || $scope->session === null || $gated === []) {
            return [];
        }

        return [new SubmitPlanTool($scope->session, $scope->run, $this->plans, array_map(fn (object $tool): string => $tool->name(), $gated))];
    }
}
