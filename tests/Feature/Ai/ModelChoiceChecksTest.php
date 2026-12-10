<?php

use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Enums\ModelSourceKind;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Inference\Models\WorkspaceModelSettings;
use Agent1o1\Inference\Prompts\AdHocPromptAgent;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\Exceptions\WorkflowValidationException;
use App\Ai\Agents\Drafting\AgentInstructionsAgent;
use App\Exceptions\ModelNotOnPlanException;
use App\Models\Agents\Agent;
use App\Models\Billing\Plan;
use App\Models\Templates\AgentTemplate;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Agents\AgentModels;
use App\Services\Agents\JudgeModel;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Ai\Audio;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['ai.providers.openai.key' => 'platform-key', 'billing.default_plan' => 'free']);

    $this->free = Plan::factory()->create(['slug' => 'free', 'credits_monthly' => 500]);
    $this->pro = Plan::factory()->create(['slug' => 'pro', 'name' => 'Pro', 'credits_monthly' => 5000]);
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->base = "/api/v1/workspaces/{$this->workspace->id}";

    $this->public = ModelCatalog::factory()->create(['slug' => 'claude-fast']);
    $this->internal = ModelCatalog::factory()->create(['slug' => 'operator-helper', 'is_internal' => true]);
    $this->inactive = ModelCatalog::factory()->create(['slug' => 'old-model', 'is_active' => false]);

    foreach ([$this->public, $this->internal] as $model) {
        ModelRoute::factory()->forCatalog($model)->create(['execution_provider' => 'openai', 'execution_model_id' => $model->slug]);
    }

    Passport::actingAs($this->owner);
});

/* --------------------------------------------------- picking a model by id */

it('refuses an internal or inactive model wherever a model id is saved', function (string $method, string $path, array $body, string $field) {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create();
    $template = AgentTemplate::factory()->forWorkspace($this->workspace)->create();
    $url = $this->base.str_replace(['{agent}', '{template}'], [$agent->id, $template->id], $path);

    foreach (['internal', 'inactive'] as $state) {
        $value = $field === 'model' ? $this->{$state}->slug : $this->{$state}->id;

        $this->json($method, $url, [...$body, $field => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
})->with([
    'new agent' => ['POST', '/agents', ['name' => 'Scout'], 'model_catalog_id'],
    'agent update' => ['PATCH', '/agents/{agent}', [], 'model_catalog_id'],
    'agent draft' => ['POST', '/agents/draft', ['prompt' => 'A researcher'], 'model_catalog_id'],
    'skill draft' => ['POST', '/skills/draft', ['prompt' => 'Summarize PDFs'], 'model_catalog_id'],
    'agent from template' => ['POST', '/agent-templates/{template}/use', ['name' => 'Scout'], 'model_catalog_id'],
    'personal assistant' => ['PATCH', '/assistant', [], 'model_catalog_id'],
    'grader model' => ['PATCH', '/agents/{agent}/evaluation-settings', [], 'model'],
]);

it('still saves an agent sent back with the model it was saved on after that model is retired', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create(['model_catalog_id' => $this->public->id]);
    $this->public->update(['is_active' => false]);

    $this->patchJson("{$this->base}/agents/{$agent->id}", ['name' => 'Renamed', 'model_catalog_id' => $this->public->id])->assertOk();

    expect($agent->fresh()->name)->toBe('Renamed');
});

it('accepts a public model and keeps a raw grader model id working', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create();

    $this->postJson("{$this->base}/agents", ['name' => 'Scout', 'model_catalog_id' => $this->public->id])->assertCreated();
    $this->patchJson("{$this->base}/agents/{$agent->id}/evaluation-settings", ['model' => 'claude-fast'])->assertOk();
    $this->patchJson("{$this->base}/agents/{$agent->id}/evaluation-settings", ['model' => 'some-raw-model-id'])->assertOk();
});

/* ------------------------------------------------- a workflow step's model */

/**
 * Publishes a one-step Ask AI workflow on `$slug`, returning the workflow.
 */
function publishAskAiOn(string $slug): Workflow
{
    $workflow = Workflow::factory()->forWorkspace(test()->workspace)->create();
    $workflow->replaceGraph(['nodes' => [['key' => 'ask', 'type' => 'ask_ai', 'config' => ['prompt' => 'Say hi', 'model_catalog_slug' => $slug]]], 'edges' => []]);
    $workflow->publishVersion(publisher: test()->owner);

    return $workflow;
}

it('refuses to publish an AI step on a model the workspace may not pick', function (string $slug, string $message) {
    if ($slug === 'claude-fast') {
        WorkspaceModelSettings::query()->updateOrCreate(['workspace_id' => $this->workspace->id], ['allowed_model_catalog_ids' => [$this->inactive->id]]);
    }

    try {
        publishAskAiOn($slug);
        $this->fail('Publishing should have been refused.');
    } catch (WorkflowValidationException $exception) {
        $issue = collect($exception->issues())->firstWhere('node_key', 'ask');

        expect($issue['field'])->toBe('model_catalog_slug')
            ->and($issue['message'])->toContain($message);
    }
})->with([
    'internal' => ['operator-helper', 'isn\'t available'],
    'inactive' => ['old-model', 'isn\'t available'],
    'unknown' => ['no-such-model', 'There is no model named no-such-model'],
    'not allowed in the workspace' => ['claude-fast', 'isn\'t allowed in this workspace'],
]);

it('publishes an AI step on a model the workspace may pick', function () {
    expect(publishAskAiOn('claude-fast')->fresh()->currentVersion)->not->toBeNull();
});

it('fails an AI step that names an internal model at run time instead of running on it', function () {
    AdHocPromptAgent::fake(['ok']);

    $step = runNodeStep('ask_ai', ['prompt' => 'Say hi', 'model_catalog_slug' => 'claude-fast'], workspace: $this->workspace);
    expect($step->status)->toBe(NodeRunStatus::Completed);

    expect(fn () => executeNode('ask_ai', ['prompt' => 'Say hi', 'model_catalog_slug' => 'operator-helper'], $this->workspace))
        ->toThrow(InvalidArgumentException::class, 'isn\'t available');
});

/* -------------------------------------------------------------- grading */

/**
 * Captures what `JudgeModel` hands `ByokProviderRegistrar::apply()`.
 *
 * @return ArrayObject<int, mixed>
 */
function captureJudgeApply(): ArrayObject
{
    $captured = new ArrayObject;
    $byok = Mockery::mock(ByokProviderRegistrar::class)->makePartial();
    $byok->shouldReceive('apply')->andReturnUsing(function (...$args) use ($captured): array {
        $captured->exchangeArray($args);

        return [$args[0], $args[1]];
    });
    app()->instance(ByokProviderRegistrar::class, $byok);

    return $captured;
}

it('grades with the agent\'s own model where the agent says it runs', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create([
        'model_catalog_id' => $this->public->id,
        'model_source' => SourcePreference::ownKey('openai')->toArray(),
    ]);
    $captured = captureJudgeApply();

    app(JudgeModel::class)->for($agent, null, $this->workspace->id, null);

    expect($captured[0])->toBe(['openai' => 'claude-fast'])
        ->and($captured[5])->toBeInstanceOf(SourcePreference::class)
        ->and($captured[5]->kind)->toBe(ModelSourceKind::OwnKey);
});

it('grades with a chosen grader model on the workspace\'s choice of source', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create([
        'model_catalog_id' => $this->public->id,
        'model_source' => SourcePreference::ownKey('openai')->toArray(),
    ]);
    $grader = ModelCatalog::factory()->create(['slug' => 'grader']);
    ModelRoute::factory()->forCatalog($grader)->create(['execution_provider' => 'openai', 'execution_model_id' => 'grader-model']);
    $captured = captureJudgeApply();

    app(JudgeModel::class)->for($agent, 'grader', $this->workspace->id, null);

    expect($captured[0])->toBe(['openai' => 'grader-model'])
        ->and($captured[5] ?? null)->toBeNull();
});

it('stops grading on a grader model the plan no longer includes', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create();
    $gated = ModelCatalog::factory()->create(['slug' => 'gated', 'min_plan_id' => $this->pro->id]);
    ModelRoute::factory()->forCatalog($gated)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gated']);

    expect(fn () => app(JudgeModel::class)->for($agent, 'gated', $this->workspace->id, null))
        ->toThrow(ModelNotOnPlanException::class);
});

it('grades with the agent\'s own model when the grader model has no route left, not with its slug as a model id', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create(['provider' => 'anthropic', 'model' => 'claude-own']);
    $agentModels = app(AgentModels::class);

    expect($agentModels->forJudging($agent, 'old-model'))->toBe(['anthropic', 'claude-own'])
        ->and($agentModels->forJudging($agent, 'some-raw-model-id'))->toBe(['anthropic', 'some-raw-model-id']);
});

/* ---------------------------------------- the agent builder's other calls */

it('rewrites instructions where the builder says the picked model runs', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create();
    $captured = captureJudgeApply();
    AgentInstructionsAgent::fake([['instructions' => 'X']]);

    $this->postJson("{$this->base}/agents/{$agent->id}/instructions/improve", [
        'model_catalog_id' => $this->public->id,
        'model_source' => ['source' => 'auto', 'strict' => false],
    ])->assertOk();

    expect($captured[5])->toBeInstanceOf(SourcePreference::class)
        ->and($captured[5]->isAutomatic())->toBeTrue();
});

it('creates an agent from a template on the picked model and source', function () {
    $template = AgentTemplate::factory()->forWorkspace($this->workspace)->create();

    $id = $this->postJson("{$this->base}/agent-templates/{$template->id}/use", [
        'name' => 'Scout',
        'model_catalog_id' => $this->public->id,
        'model_source' => ['source' => 'auto', 'strict' => false],
    ])->assertSuccessful()->json('data.agent.id');

    $agent = Agent::query()->findOrFail($id);

    expect($agent->model_catalog_id)->toBe($this->public->id)
        ->and(SourcePreference::fromArray($agent->model_source)?->isAutomatic())->toBeTrue();
});

/* ------------------------------------------------------------ media steps */

it('speaks on the workspace\'s own key for the platform\'s audio provider', function () {
    config(['ai.default_for_audio' => 'openai']);
    WorkspaceAiKeyPolicy::query()->create(['workspace_id' => $this->workspace->id, 'platform_usage' => 'fallback']);
    $credential = AiProviderCredential::factory()->forWorkspace($this->workspace)->create();
    Audio::fake();

    $step = runNodeStep('ai_speech', ['text' => 'Your report is ready.'], workspace: $this->workspace);

    expect($step->status)->toBe(NodeRunStatus::Completed);
    Audio::assertGenerated(fn ($prompt): bool => $prompt->provider->name() === "byok-{$credential->id}");
});

it('refuses a media step on the platform key when the workspace allows only its own keys', function () {
    config(['ai.default_for_audio' => 'openai']);
    WorkspaceAiKeyPolicy::query()->create(['workspace_id' => $this->workspace->id, 'platform_usage' => 'never']);
    Audio::fake();

    $step = runNodeStep('ai_speech', ['text' => 'Your report is ready.'], workspace: $this->workspace);

    expect($step->status)->toBe(NodeRunStatus::Failed);
    Audio::assertNothingGenerated();
});
