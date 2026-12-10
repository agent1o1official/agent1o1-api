<?php

namespace App\Services\Ai;

use Agent1o1\Inference\Support\PromptResult;
use Agent1o1\Inference\Support\TimedPrompt;
use App\Actions\Billing\DeductCreditsAction;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\CreditMeter;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Ai\Contracts\Agent;

/**
 * A one-shot prompt that is billed on its own, outside any `Run`: drafting
 * an agent or skill, rewriting instructions, trying a model, a builder
 * assist, a page design, an action review. Prompts through `TimedPrompt`
 * and charges the workspace through `CreditMeter`'s price for that kind of
 * call, so every feature that bills this way does it identically.
 *
 * Charges allow overdraft: the call has already been paid for upstream, and
 * the credit gate in front of it is what refuses an empty balance.
 */
class ChargedPrompts
{
    public function __construct(
        private readonly DeductCreditsAction $deductCredits,
        private readonly CreditMeter $meter,
    ) {}

    /**
     * Prompts `$agent` once and charges `$workspace` for it.
     *
     * @param  string|array<string, string|null>|null  $provider
     */
    public function run(
        Workspace $workspace,
        Agent $agent,
        string $prompt,
        CreditTransactionType $type,
        string $reason,
        string|array|null $provider = null,
        ?string $model = null,
        ?string $sourceId = null,
    ): PromptResult {
        $result = TimedPrompt::run($agent, $prompt, provider: $provider, model: $model);

        $this->charge($workspace, $type, $result->usage, $reason, $sourceId);

        return $result;
    }

    /**
     * Prompts `$agent` once for what it submits through `$tool`, and charges
     * `$workspace` only when it submitted something: a call with no usable
     * answer throws before anything is charged.
     *
     * @param  string|array<string, string|null>|null  $provider
     * @return array<string, mixed>
     */
    public function submission(
        Workspace $workspace,
        Agent $agent,
        string $tool,
        string $prompt,
        CreditTransactionType $type,
        string $reason,
        string|array|null $provider = null,
        ?string $model = null,
    ): array {
        $result = TimedPrompt::run($agent, $prompt, provider: $provider, model: $model);
        $arguments = $result->submission($tool);

        $this->charge($workspace, $type, $result->usage, $reason);

        return $arguments;
    }

    /**
     * Charges `$workspace` for a call already made, returning the credits.
     * `$sourceId` identifies what was charged for; a fresh id by default.
     *
     * @param  array<string, mixed>  $usage
     */
    public function charge(Workspace $workspace, CreditTransactionType $type, array $usage, string $reason, ?string $sourceId = null): int
    {
        $credits = $this->costFor($type, $usage);

        $this->deductCredits->execute(
            $workspace,
            $type,
            $sourceId ?? (string) Str::orderedUuid(),
            $credits,
            $reason,
            allowOverdraft: true,
        );

        return $credits;
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    private function costFor(CreditTransactionType $type, array $usage): int
    {
        return match ($type) {
            CreditTransactionType::AgentDraft => $this->meter->costForAgentDraft($usage),
            CreditTransactionType::SkillDraft => $this->meter->costForSkillDraft($usage),
            CreditTransactionType::ModelTrial => $this->meter->costForModelTrial($usage),
            CreditTransactionType::WorkflowBuilder => $this->meter->costForWorkflowBuilder($usage),
            CreditTransactionType::PageGeneration => $this->meter->costForPageGeneration($usage),
            CreditTransactionType::ActionReview => $this->meter->costForActionReview($usage),
            CreditTransactionType::AssistantTurn => $this->meter->costForAssistantTurn($usage),
            default => throw new InvalidArgumentException("[{$type->value}] is not billed as a one-shot prompt."),
        };
    }
}
