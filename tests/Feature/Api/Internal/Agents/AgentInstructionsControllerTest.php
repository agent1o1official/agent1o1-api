<?php

use App\Ai\Agents\Drafting\AgentInstructionsAgent;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Agents\Agent;
use App\Models\Ai\ModelCatalog;
use App\Models\Ai\WorkspaceModelSettings;
use App\Models\Billing\CreditTransaction;
use App\Models\User;
use App\Services\Ai\ModelCatalogResolver;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Passport\Passport;

/**
 * @return array{0: string, 1: Agent}
 */
function improveInstructionsEndpoint(): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create([
        'name' => 'Competitor Scout',
        'description' => 'Researches competitors.',
        'instructions' => 'Always cite sources.',
    ]);
    $agent->toolBindings()->create(['node_type' => 'call_api', 'config' => [], 'exposed_fields' => []]);

    Passport::actingAs($owner);

    return ["/api/v1/workspaces/{$workspace->id}/agents/{$agent->id}/instructions/improve", $agent];
}

it('rewrites instructions from the agent\'s purpose, tools and the requested change without saving them', function () {
    [$url, $agent] = improveInstructionsEndpoint();

    AgentInstructionsAgent::fake([[
        'instructions' => "  You are a competitor research analyst.\nAlways cite sources.  ",
    ]]);

    $this->postJson($url, ['request' => 'Focus on pricing'])
        ->assertOk()
        ->assertJsonPath('data.instructions', "You are a competitor research analyst.\nAlways cite sources.");

    AgentInstructionsAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('Name: Competitor Scout')
        && $prompt->contains('Purpose: Researches competitors.')
        && $prompt->contains('Always cite sources.')
        && $prompt->contains('- call_api: Call API: Makes a generic outbound HTTP request')
        && $prompt->contains('Requested change: Focus on pricing'));

    expect($agent->fresh()->instructions)->toBe('Always cite sources.');
    expect(CreditTransaction::where('source_type', CreditTransactionType::AgentDraft)->sole()->credits)->toBeGreaterThan(0);
});

it('works for an agent that has no instructions yet', function () {
    [$url, $agent] = improveInstructionsEndpoint();
    $agent->update(['instructions' => null]);

    AgentInstructionsAgent::fake([['instructions' => 'You are a researcher.']]);

    $this->postJson($url)->assertOk()->assertJsonPath('data.instructions', 'You are a researcher.');

    AgentInstructionsAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains("Current instructions:\n(none)"));
});

it('rewrites the unsaved instructions it is sent instead of the saved ones', function () {
    [$url] = improveInstructionsEndpoint();

    AgentInstructionsAgent::fake([['instructions' => 'X']]);

    $this->postJson($url, ['instructions' => 'Reply in French.'])->assertOk();

    AgentInstructionsAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains("Current instructions:\nReply in French.")
        && ! $prompt->contains('Always cite sources.'));
});

it('refuses an agent from another workspace', function () {
    [, $agent] = improveInstructionsEndpoint();
    $other = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Other']);
    $foreign = Agent::factory()->forWorkspace($other)->create();

    $this->postJson("/api/v1/workspaces/{$agent->workspace_id}/agents/{$foreign->id}/instructions/improve")->assertNotFound();
});

it('rewrites with the model picked in the builder instead of the saved one', function () {
    [$url] = improveInstructionsEndpoint();
    $model = ModelCatalog::factory()->create(['slug' => 'claude-fast']);

    $resolver = Mockery::mock(ModelCatalogResolver::class)->makePartial();
    $resolver->shouldReceive('providerChain')->once()->with('claude-fast')->andReturn(['openai' => 'gpt-4o']);
    $resolver->shouldNotReceive('forAgent');
    app()->instance(ModelCatalogResolver::class, $resolver);

    AgentInstructionsAgent::fake([['instructions' => 'X']]);

    $this->postJson($url, ['model_catalog_id' => $model->id])->assertOk();
});

it('refuses a picked model the workspace has not allowed, without calling the model', function () {
    [$url, $agent] = improveInstructionsEndpoint();
    $model = ModelCatalog::factory()->create();
    WorkspaceModelSettings::query()->updateOrCreate(['workspace_id' => $agent->workspace_id], ['allowed_model_catalog_ids' => [ModelCatalog::factory()->create()->id]]);

    AgentInstructionsAgent::fake([]);

    $this->postJson($url, ['model_catalog_id' => $model->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('model_catalog_id');

    AgentInstructionsAgent::assertNeverPrompted();
});
