<?php

use Agent1o1\Inference\Access\SourceId;
use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Exceptions\ModelSourceUnavailableException;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\AiProviderPause;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Inference\Models\WorkspaceModelPreference;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Assistant\Assistant;
use App\Models\User;
use App\Models\Workspaces\AuditLog;
use App\Services\Assistant\Runtime\AssistantModel;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['ai.providers.anthropic.key' => 'platform-anthropic-key', 'ai.providers.openrouter.key' => 'platform-openrouter-key', 'ai.providers.openai.key' => null]);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->base = "/api/v1/workspaces/{$this->workspace->id}";

    $this->claude = ModelCatalog::factory()->create(['slug' => 'claude', 'display_name' => 'Claude', 'brand' => 'anthropic']);
    $this->direct = $this->claude->routes()->create(['execution_provider' => 'anthropic', 'execution_model_id' => 'claude-x', 'priority' => 0, 'member_label' => 'Fast lane']);
    $this->resold = $this->claude->routes()->create(['execution_provider' => 'openrouter', 'execution_model_id' => 'anthropic/claude-x', 'priority' => 1, 'member_label' => 'Economy']);

    Passport::actingAs($this->owner);
});

function sourcesFor($test, string $slug = 'claude'): array
{
    return collect($test->getJson("/api/v1/model-catalog?workspace_id={$test->workspace->id}")->assertOk()->json('data.model_catalog'))->keyBy('slug')[$slug];
}

function chainFor(string $slug = 'claude'): array
{
    return app(ByokProviderRegistrar::class)->apply(app(ModelCatalogResolver::class)->providerChain($slug), null, test()->workspace->id, test()->owner->id);
}

it('lists Automatic, the platform routes under their labels and the member\'s own keys, never the supplier', function () {
    $entry = $this->getJson("/api/v1/model-catalog?workspace_id={$this->workspace->id}")->assertOk();

    $claude = collect($entry->json('data.model_catalog'))->firstWhere('slug', 'claude');

    expect(collect($claude['sources'])->pluck('label')->all())->toBe(['Automatic', 'Fast lane', 'Economy', 'Your Anthropic key', 'Your OpenRouter key'])
        ->and($claude['selected_source'])->toBe('auto')
        ->and($claude['can_choose_source'])->toBeTrue()
        ->and(collect($claude['sources'])->firstWhere('label', 'Your Anthropic key')['unavailable_reason'])->toBe('needs_key')
        ->and($entry->getContent())->not->toContain('anthropic/claude-x')->not->toContain($this->resold->id);
});

it('labels an unlabelled route with the model\'s maker, and shows one source per label', function () {
    $this->direct->update(['member_label' => null]);
    $this->resold->update(['member_label' => null]);

    $labels = collect(sourcesFor($this)['sources'])->where('kind', 'platform')->pluck('label')->all();

    expect($labels)->toBe(['Anthropic']);
});

it('runs the chosen platform source first, and keeps the rest behind it', function () {
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => SourceId::forRoute($this->resold->id)])
        ->assertOk()
        ->assertJsonPath('data.preference.selected_source', SourceId::forRoute($this->resold->id));

    expect(chainFor())->toBe([['openrouter' => 'anthropic/claude-x', 'anthropic' => 'claude-x'], null])
        ->and(sourcesFor($this)['selected_source'])->toBe(SourceId::forRoute($this->resold->id))
        ->and(AuditLog::query()->where('action', 'model_source.changed')->exists())->toBeTrue();
});

it('runs only the chosen source when strict, and says so by its label when it can\'t run', function () {
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => SourceId::forRoute($this->resold->id), 'strict' => true])->assertOk();

    expect(chainFor())->toBe([['openrouter' => 'anthropic/claude-x'], null]);

    AiProviderPause::query()->create(['provider' => 'openrouter', 'reason' => 'test', 'paused_at' => now()]);

    expect(fn () => chainFor())->toThrow(ModelSourceUnavailableException::class, 'Economy');
});

it('falls back to the other sources when a chosen source is paused and not strict', function () {
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => SourceId::forRoute($this->resold->id)])->assertOk();
    AiProviderPause::query()->create(['provider' => 'openrouter', 'reason' => 'test', 'paused_at' => now()]);

    expect(chainFor())->toBe([['anthropic' => 'claude-x'], null]);
});

it('runs the workspace\'s own key when that is the choice', function () {
    $key = AiProviderCredential::factory()->forWorkspace($this->workspace)->provider('openrouter')->default()->create(['data' => ['api_key' => 'sk-team']]);
    WorkspaceAiKeyPolicy::query()->create(['workspace_id' => $this->workspace->id, 'platform_usage' => 'fallback']);

    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => 'key:openrouter', 'strict' => true])->assertOk();

    expect(chainFor())->toBe([["byok-{$key->id}" => 'anthropic/claude-x'], null]);
});

it('goes back to Automatic', function () {
    WorkspaceModelPreference::factory()->route($this->resold)->create(['workspace_id' => $this->workspace->id]);

    $this->deleteJson("{$this->base}/model-preferences/{$this->claude->id}")->assertOk()->assertJsonPath('data.preference.selected_source', 'auto');

    expect(WorkspaceModelPreference::query()->count())->toBe(0)
        ->and(chainFor())->toBe([['anthropic' => 'claude-x', 'openrouter' => 'anthropic/claude-x'], null]);
});

it('refuses a forged source, an own key the workspace hasn\'t added, and a source that can\'t run', function () {
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => 'src_'.str_repeat('a', 24)])->assertUnprocessable()->assertJsonValidationErrors('source');
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => 'key:anthropic'])->assertUnprocessable();

    AiProviderPause::query()->create(['provider' => 'openrouter', 'reason' => 'test', 'paused_at' => now()]);

    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => SourceId::forRoute($this->resold->id)])->assertUnprocessable();
    expect(WorkspaceModelPreference::query()->count())->toBe(0);
});

it('lets only someone who can update the workspace choose', function () {
    $member = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $member->id, 'role' => Role::Member, 'joined_at' => now()]);
    Passport::actingAs($member);

    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => 'auto'])->assertForbidden();
    $this->deleteJson("{$this->base}/model-preferences/{$this->claude->id}")->assertForbidden();

    expect(sourcesFor($this)['can_choose_source'])->toBeFalse();
});

it('hides a route the operator made not choosable', function () {
    $this->resold->update(['member_selectable' => false]);

    expect(collect(sourcesFor($this)['sources'])->pluck('label'))->not->toContain('Economy');
    $this->putJson("{$this->base}/model-preferences/{$this->claude->id}", ['source' => SourceId::forRoute($this->resold->id)])->assertUnprocessable();
});

it('treats a choice whose route was removed as Automatic', function () {
    WorkspaceModelPreference::factory()->route($this->resold, strict: true)->create(['workspace_id' => $this->workspace->id]);
    $this->resold->delete();

    expect(chainFor())->toBe([['anthropic' => 'claude-x'], null])
        ->and(sourcesFor($this)['selected_source'])->toBe('auto');
});

it('lets an agent choose its own source over the workspace\'s', function () {
    WorkspaceModelPreference::factory()->route($this->direct, strict: true)->create(['workspace_id' => $this->workspace->id]);
    $agent = Agent::factory()->forWorkspace($this->workspace)->create(['model_catalog_id' => $this->claude->id]);

    $this->patchJson("{$this->base}/agents/{$agent->id}", ['model_source' => ['source' => SourceId::forRoute($this->resold->id), 'strict' => true]])
        ->assertOk()
        ->assertJsonPath('data.agent.model_source.source', SourceId::forRoute($this->resold->id));

    $preference = SourcePreference::fromArray($agent->fresh()->model_source);
    $chain = app(ByokProviderRegistrar::class)->apply(app(ModelCatalogResolver::class)->providerChain('claude'), null, $this->workspace->id, $this->owner->id, preference: $preference);

    expect($chain)->toBe([['openrouter' => 'anthropic/claude-x'], null]);

    $this->patchJson("{$this->base}/agents/{$agent->id}", ['model_source' => ['source' => 'nope']])->assertUnprocessable();
    $this->patchJson("{$this->base}/agents/{$agent->id}", ['model_source' => null])->assertOk()->assertJsonPath('data.agent.model_source', null);
});

it('lets the personal assistant choose its own source, and forgets it with a new model', function () {
    $this->patchJson("{$this->base}/assistant", ['model_catalog_id' => $this->claude->id, 'model_source' => ['source' => SourceId::forRoute($this->resold->id), 'strict' => true]])
        ->assertOk()
        ->assertJsonPath('data.assistant.model_source.source', SourceId::forRoute($this->resold->id))
        ->assertJsonPath('data.assistant.model_source.strict', true);

    $assistant = Assistant::query()->where('user_id', $this->owner->id)->firstOrFail();

    expect(app(AssistantModel::class)->for($assistant))->toBe([['openrouter' => 'anthropic/claude-x'], null]);

    $this->patchJson("{$this->base}/assistant", ['model_source' => ['source' => 'nope']])->assertUnprocessable();

    $other = ModelCatalog::factory()->create(['slug' => 'other']);
    $other->routes()->create(['execution_provider' => 'anthropic', 'execution_model_id' => 'other-x', 'priority' => 0]);

    $this->patchJson("{$this->base}/assistant", ['model_catalog_id' => $other->id])
        ->assertOk()
        ->assertJsonPath('data.assistant.model_source', null);
});

it('offers a workflow step the model\'s sources', function () {
    $this->postJson("{$this->base}/nodes/options", ['type' => 'ask_ai', 'field' => 'model_source', 'config' => ['model_catalog_slug' => 'claude']])
        ->assertOk()
        ->assertJsonPath('data.options.0.label', 'Automatic')
        ->assertJsonPath('data.options.1.label', 'Fast lane')
        ->assertJsonPath('data.options.2.value', SourceId::forRoute($this->resold->id));
});

it('still saves an agent whose chosen source was removed, sent back unchanged', function () {
    $agent = Agent::factory()->forWorkspace($this->workspace)->create([
        'model_catalog_id' => $this->claude->id,
        'model_source' => SourcePreference::platform($this->resold->id)->toArray(),
    ]);
    $staleId = SourceId::forRoute($this->resold->id);
    $this->resold->delete();

    $this->patchJson("{$this->base}/agents/{$agent->id}", ['name' => 'Renamed', 'model_source' => ['source' => $staleId, 'strict' => false]])
        ->assertOk();

    expect(chainFor())->toBe([['anthropic' => 'claude-x'], null]);
    $this->patchJson("{$this->base}/agents/{$agent->id}", ['model_source' => ['source' => SourceId::forRoute(fake()->uuid())]])->assertUnprocessable();
});
