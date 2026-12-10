<?php

namespace App\Services\Agents;

use Agent1o1\Agents\Models\Agent;
use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\WorkspaceModels;

/**
 * The provider/model to grade `$agent`'s work with: session grading, AI-judge
 * eval checks, reflections and action review all ask here, so they agree.
 *
 * The grader model (`AgentEvaluationSettings::model`) wins when set; without
 * one it's the agent's own model, run where the agent's own "Runs on" choice
 * (`Agent::model_source`) says, as its turns are. Either way the workspace's
 * plan is checked first, like `AgentRunner` does for the agent itself, so a
 * workspace that downgrades stops grading on a model it can no longer use.
 * See `AgentModels::forJudging()` for how the grader model resolves.
 */
class JudgeModel
{
    public function __construct(
        private readonly AgentModels $agentModels,
        private readonly ByokProviderRegistrar $byok,
        private readonly WorkspaceModels $workspaceModels,
    ) {}

    /**
     * @return array{0: string|array<string, string|null>|null, 1: ?string}
     */
    public function for(Agent $agent, ?string $judgeModel, string $workspaceId, ?string $userId): array
    {
        $judgeModel = filled($judgeModel) ? $judgeModel : null;

        $this->workspaceModels->ensurePlanAllows($workspaceId, $judgeModel ?? $agent->modelCatalog);

        [$provider, $model] = $this->agentModels->forJudging($agent, $judgeModel);

        // The agent's own source choice belongs to the agent's own model.
        $preference = $judgeModel === null ? SourcePreference::fromArray($agent->model_source) : null;

        return $this->byok->apply($provider, $model, $workspaceId, $userId, preference: $preference);
    }
}
