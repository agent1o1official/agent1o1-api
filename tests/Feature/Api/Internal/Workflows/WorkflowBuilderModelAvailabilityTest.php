<?php

use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\ModelCatalog;
use App\Jobs\Workflows\ProcessWorkflowBuilderMessageJob;
use App\Models\User;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;

beforeEach(function () {
    Queue::fake();
    config(['ai.providers.keyed' => ['driver' => 'openai-compatible', 'key' => 'sk-test'], 'ai.providers.openai.key' => null]);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->sessionsUrl = "/api/v1/workspaces/{$this->workspace->id}/workflow-builder-sessions";

    Passport::actingAs($this->owner);
});

it('reports no model and refuses messages when neither the member nor the platform provides one', function () {
    $session = WorkflowBuilderSession::factory()->forWorkspace($this->workspace, $this->owner)->create();
    ModelCatalog::factory()->create()->routes()->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-4o', 'priority' => 0]);
    ModelCatalog::factory()->create(['slug' => ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG, 'is_internal' => true]);

    $this->getJson("{$this->sessionsUrl}/model-availability")
        ->assertOk()
        ->assertJsonPath('data.is_available', false);

    $this->postJson("{$this->sessionsUrl}/{$session->id}/messages", ['message' => 'Add a Slack step.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('model');

    expect($session->messages()->count())->toBe(0);
    Queue::assertNotPushed(ProcessWorkflowBuilderMessageJob::class);
});

it('does not create a session when its first prompt has no model to run on', function () {
    $this->postJson($this->sessionsUrl, ['prompt' => 'Notify me on signup'])
        ->assertUnprocessable();

    expect(WorkflowBuilderSession::query()->count())->toBe(0);
});

it('is available when a source can serve a model', function (Closure $setUp) {
    $setUp($this);

    $this->getJson("{$this->sessionsUrl}/model-availability")
        ->assertOk()
        ->assertJsonPath('data.is_available', true);
})->with([
    'a platform model in the picker' => [function () {
        ModelCatalog::factory()->create()->routes()->create(['execution_provider' => 'keyed', 'execution_model_id' => 'm', 'priority' => 0]);
    }],
    'the builder\'s own internal model' => [function () {
        ModelCatalog::factory()->create(['slug' => ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG, 'is_internal' => true])
            ->routes()->create(['execution_provider' => 'keyed', 'execution_model_id' => 'm', 'priority' => 0]);
    }],
    'the workspace\'s own provider key' => [function ($test) {
        ModelCatalog::factory()->create()->routes()->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-4o', 'priority' => 0]);
        AiProviderCredential::factory()->forWorkspace($test->workspace)->create();
    }],
]);
