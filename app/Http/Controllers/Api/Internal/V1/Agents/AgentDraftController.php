<?php

namespace App\Http\Controllers\Api\Internal\V1\Agents;

use App\Ai\Agents\Drafting\AgentDraftAgent;
use App\Ai\Tools\Submissions\SubmitAgentDraftTool;
use App\Enums\Billing\CreditTransactionType;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Agents\DraftAgentRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Ai\ModelCatalog;
use App\Models\Workspaces\Workspace;
use App\Services\Ai\ByokProviderRegistrar;
use App\Services\Ai\ChargedPrompts;
use App\Services\Ai\ModelCatalogResolver;
use App\Services\Billing\CreditGate;
use Illuminate\Support\Arr;

/**
 * Drafts a new agent's name, description, instructions and look from a
 * plain-language description, using the model the user picked for it. Nothing
 * is saved; the builder creates the agent from the draft.
 */
class AgentDraftController extends Controller
{
    public function __invoke(
        DraftAgentRequest $request,
        Workspace $workspace,
        ModelCatalogResolver $modelCatalog,
        ByokProviderRegistrar $byok,
        CreditGate $creditGate,
        ChargedPrompts $prompts,
    ) {
        $this->requirePermission(Permission::AgentManage);
        $creditGate->assertCanStartRun($workspace);

        $catalog = ModelCatalog::query()->findOrFail($request->validated('model_catalog_id'));

        [$provider] = $byok->apply($modelCatalog->providerChain($catalog->slug), null, $workspace->id, $request->user()->id);

        $draft = Arr::only(
            $prompts->run($workspace, new AgentDraftAgent, $request->validated('prompt'), CreditTransactionType::AgentDraft, 'Agent draft', $provider)
                ->submission(SubmitAgentDraftTool::NAME),
            ['name', 'description', 'instructions', 'icon', 'color'],
        );

        $draft['icon'] = in_array($draft['icon'] ?? null, Agent::ICONS, true) ? $draft['icon'] : Agent::ICONS[0];
        $draft['color'] = in_array($draft['color'] ?? null, Agent::COLORS, true) ? $draft['color'] : Agent::COLORS[0];

        return ApiResponse::success(['draft' => $draft]);
    }
}
