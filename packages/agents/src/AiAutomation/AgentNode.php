<?php

namespace Agent1o1\Agents\AiAutomation;

use Agent1o1\Agents\AgentRunner;
use Agent1o1\Agents\Exceptions\AgentTurnPausedException;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\AgentMessage;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Contracts\ResumesAfterApproval;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\NodeAwaitsApproval;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use RuntimeException;

/**
 * Embeds an `Agent` inside a workflow: the Workflow→Agent direction (Stage 7's
 * `WorkflowTool` is the reverse, Agent→Workflow), and this app's version of
 * the Agent node.
 * Ported design from the old project's `AgentStepHandler`: resolves the
 * `Agent` scoped to the run's workspace and prompts it via
 * `AgentRunner::askInConversation()`, which persists the turn as a real
 * conversation (see that method's docblock for why, and for how
 * `previous_conversation_id`/`conversation_id` continuity works) and returns
 * `{text, usage, conversation_id, messages, attachment_names}`. `usage` lands
 * on `NodeRun.usage` the same way `AskAiNode`'s does
 * (`WorkflowRunner::executeNodeContract()`), which is all `CreditMeter` needs;
 * no separate credit-accounting wiring for this node beyond its
 * `config('billing.node_costs.agent')` surcharge.
 *
 * `config.prompt` is already `{{ }}`-resolved by the time `execute()` sees it
 * (`WorkflowRunner`'s templating pass runs before any node type): omitting
 * it falls back to `input.message` from the run's own input, mirroring the
 * old project's default.
 */
#[Node('Agent', 'Prompts one of this workspace\'s Agents (with its instructions, skills, and tools) and returns its reply.', ActionEffect::Read, category: NodeCategory::AiAutomation)]
class AgentNode implements DeclaresEffect, HasIcon, NodeContract, ResumesAfterApproval
{
    use DescribedByAttributes;

    public function __construct(private readonly AgentRunner $runner) {}

    public function icon(): string
    {
        return 'robot-01';
    }

    protected function configFields(): array
    {
        return [
            'agent_id' => Field::required(Field::dynamic('Agent', 'workspace.agents', allowCustom: false)),
            'prompt' => Field::textarea('Message', 'What to send the agent. Defaults to the run input\'s message.'),
            'previous_conversation_id' => Field::advanced(Field::text('Continue conversation', 'A conversation ID from an earlier Agent step, to keep its context.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $agent = Agent::query()
            ->where('id', $config['agent_id'] ?? null)
            ->where('workspace_id', $run->workspaceId())
            ->first();

        if ($agent === null) {
            throw new InvalidArgumentException("Agent [{$config['agent_id']}] does not exist in this workspace.");
        }

        $prompt = $config['prompt'] ?? (string) Arr::get($context, 'input.message', '');

        try {
            return $this->runner->askInConversation($agent, $this->storedRun($run), $prompt, $config['previous_conversation_id'] ?? null);
        } catch (AgentTurnPausedException $paused) {
            throw $this->awaitingApproval($paused);
        }
    }

    /**
     * Continues the agent's conversation once its waiting actions are decided.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function resume(RunContext $run, array $state): array
    {
        $session = AgentSession::query()->find($state['agent_session_id'] ?? null);
        $message = AgentMessage::query()->find($state['message_id'] ?? null);

        if ($session === null || $message === null) {
            throw new RuntimeException('The paused agent conversation no longer exists.');
        }

        try {
            return $this->runner->resumeInConversation($this->storedRun($run), $session, $message);
        } catch (AgentTurnPausedException $paused) {
            throw $this->awaitingApproval($paused);
        }
    }

    /**
     * The agent stopped on an action needing approval: the step waits with its
     * conversation noted, and the waiting actions are tied to it (see
     * `TieAgentActionsToStep`) so a decision resumes it.
     */
    private function awaitingApproval(AgentTurnPausedException $paused): NodeAwaitsApproval
    {
        return new NodeAwaitsApproval([
            'awaiting_approval' => true,
            'agent_session_id' => $paused->session->id,
            'message_id' => $paused->agentMessage->id,
        ]);
    }

    /**
     * The run as the app stores it: the agent runner reads its relations and
     * records the agent's step on it. The workflow engine always passes that
     * model, so it is only loaded when some other run context comes in.
     */
    private function storedRun(RunContext $run): Run
    {
        return $run instanceof Run ? $run : Run::query()->findOrFail($run->runId());
    }
}
