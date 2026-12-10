<?php

use Agent1o1\Inference\Models\AiEndpoint;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\Ai\ProviderModelKind;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelImport;
use App\Models\Ai\ProviderModelSync;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.openai.key' => 'sk-platform-secret-openai']);

    $this->headers = superAdminHeaders(superAdmin(SuperAdminRole::Viewer));
});

/**
 * The model ids a discovery list request returns, in order.
 *
 * @return list<string>
 */
function discoveredIds(string $query = ''): array
{
    return array_column(test()->withHeaders(test()->headers)->getJson(saUrl("models/discovery/models?{$query}"))->assertOk()->json('data'), 'model_id');
}

it('lets every role browse discovered models', function (SuperAdminRole $role) {
    ProviderModel::factory()->listed('openai', 'gpt-a')->create();

    $this->withHeaders(superAdminHeaders(superAdmin($role)))->getJson(saUrl('models/discovery/models'))
        ->assertOk()
        ->assertJsonPath('data.0.model_id', 'gpt-a')
        ->assertJsonPath('meta.total', 1);
})->with(array_map(fn (SuperAdminRole $role) => [$role], SuperAdminRole::cases()));

it('returns 401 without a token', function () {
    $this->getJson(saUrl('models/discovery/models'))->assertUnauthorized();
});

it('lists available chat models by default', function () {
    $catalog = ModelCatalog::factory()->create();
    ProviderModel::factory()->listed('openai', 'available')->create();
    ProviderModel::factory()->listed('openai', 'linked')->linkedTo($catalog)->create();
    ProviderModel::factory()->listed('openai', 'ignored')->ignored()->create();
    ProviderModel::factory()->listed('openai', 'gone')->missing()->create();
    ProviderModel::factory()->listed('openai', 'embedder')->kind(ProviderModelKind::Embedding)->create();

    expect(discoveredIds())->toBe(['available'])
        ->and(discoveredIds('status=linked'))->toBe(['linked'])
        ->and(discoveredIds('status=ignored'))->toBe(['ignored'])
        ->and(discoveredIds('status=missing'))->toBe(['gone'])
        ->and(discoveredIds('kind[]=embedding'))->toBe(['embedder'])
        ->and(discoveredIds('status=all&kind[]=all'))->toHaveCount(5);
});

it('shows recently seen models as new', function () {
    ProviderModel::factory()->listed('openai', 'old')->create();
    ProviderModel::factory()->listed('openai', 'fresh')->recent()->create();

    expect(discoveredIds('status=new'))->toBe(['fresh']);
});

it('filters by provider, brand, search, capabilities, context, price and free', function () {
    ProviderModel::factory()->openrouter('anthropic/claude-haiku-4.5')->create(['display_name' => 'Claude Haiku', 'context_window' => 200000]);
    ProviderModel::factory()->openrouter('meta-llama/llama-4:free')->create([
        'brand' => 'meta-llama', 'is_free' => true, 'context_window' => 32000,
        'capabilities' => ['tool_use' => false, 'vision' => false, 'reasoning' => false],
        'pricing' => ['input' => 0, 'output' => 0, 'cache_read' => null, 'cache_write' => null],
    ]);
    ProviderModel::factory()->listed('openai', 'gpt-a')->create(['brand' => 'openai', 'context_window' => null]);

    expect(discoveredIds('provider[]=openai'))->toBe(['gpt-a'])
        ->and(discoveredIds('brand[]=anthropic'))->toBe(['anthropic/claude-haiku-4.5'])
        ->and(discoveredIds('q=haiku'))->toBe(['anthropic/claude-haiku-4.5'])
        ->and(discoveredIds('tool_use=1'))->toBe(['anthropic/claude-haiku-4.5'])
        ->and(discoveredIds('vision=0&provider[]=openrouter'))->toBe(['meta-llama/llama-4:free'])
        ->and(discoveredIds('min_context=100000'))->toBe(['anthropic/claude-haiku-4.5'])
        ->and(discoveredIds('max_input_price=0.5'))->toBe(['meta-llama/llama-4:free'])
        ->and(discoveredIds('max_output_price=10&provider[]=openrouter&sort=output_price&direction=desc'))->toBe(['anthropic/claude-haiku-4.5', 'meta-llama/llama-4:free'])
        ->and(discoveredIds('free=1'))->toBe(['meta-llama/llama-4:free']);
});

it('sorts by name, price, context and newest', function () {
    ProviderModel::factory()->listed('openai', 'b-model')->create(['display_name' => 'Bravo', 'context_window' => 8000, 'pricing' => ['input' => 2, 'output' => 4], 'first_seen_at' => now()->subDays(3)]);
    ProviderModel::factory()->listed('openai', 'a-model')->create(['display_name' => 'Alpha', 'context_window' => 128000, 'pricing' => ['input' => 1, 'output' => 8], 'first_seen_at' => now()->subDays(5)]);
    ProviderModel::factory()->listed('openai', 'c-model')->create(['display_name' => 'Charlie', 'context_window' => null, 'pricing' => null, 'first_seen_at' => now()->subDay()]);

    expect(discoveredIds())->toBe(['a-model', 'b-model', 'c-model'])
        ->and(discoveredIds('sort=input_price'))->toBe(['a-model', 'b-model', 'c-model'])
        ->and(discoveredIds('sort=output_price&direction=desc'))->toBe(['a-model', 'b-model', 'c-model'])
        ->and(discoveredIds('sort=context&direction=desc'))->toBe(['a-model', 'b-model', 'c-model'])
        ->and(discoveredIds('sort=newest'))->toBe(['c-model', 'b-model', 'a-model']);
});

it('rejects an unknown status or sort with 422', function () {
    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/models?status=bogus&sort=nope'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'sort']);
});

it('suggests the catalog entry a model most likely is, and counts its other providers', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'claude-haiku']);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'anthropic', 'execution_model_id' => 'claude-haiku-4-5-20251001']);
    ProviderModel::factory()->openrouter('anthropic/claude-haiku-4.5')->create();
    ProviderModel::factory()->listed('bedrock', 'anthropic.claude-haiku-4-5')->create(['canonical_key' => 'claude-haiku-4-5']);

    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/models?provider[]=openrouter'))
        ->assertOk()
        ->assertJsonPath('data.0.suggested_catalog.slug', 'claude-haiku')
        ->assertJsonPath('data.0.sibling_count', 1)
        ->assertJsonPath('data.0.status', 'available');
});

it('shows one model in full, with the same model at other providers', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'gpt-a']);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-a']);
    $model = ProviderModel::factory()->listed('openai', 'gpt-a')->linkedTo($catalog)->create(['raw' => ['id' => 'gpt-a', 'owned_by' => 'system']]);
    ProviderModel::factory()->openrouter('openai/gpt-a')->create();

    $this->withHeaders($this->headers)->getJson(saUrl("models/discovery/models/{$model->id}"))
        ->assertOk()
        ->assertJsonPath('data.raw.owned_by', 'system')
        ->assertJsonPath('data.status', 'linked')
        ->assertJsonPath('data.linked_catalog.slug', 'gpt-a')
        ->assertJsonPath('data.siblings.0.provider', 'openrouter')
        ->assertJsonPath('data.catalog.routes.0.provider', 'openai');
});

it('counts facets under the other filters, ignoring each facet\'s own', function () {
    ProviderModel::factory()->listed('openai', 'gpt-a')->create(['brand' => 'openai']);
    ProviderModel::factory()->openrouter('anthropic/claude-a')->create();
    ProviderModel::factory()->openrouter('openai/gpt-b')->create(['brand' => 'openai']);
    ProviderModel::factory()->listed('openai', 'gpt-ignored')->ignored()->create(['brand' => 'openai']);

    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/facets?provider[]=openai'))
        ->assertOk()
        ->assertJsonPath('data.provider', ['openai' => 1, 'openrouter' => 2])
        ->assertJsonPath('data.brand', ['openai' => 1])
        ->assertJsonPath('data.kind', ['chat' => 1])
        ->assertJsonPath('data.status.available', 1)
        ->assertJsonPath('data.status.ignored', 1)
        ->assertJsonPath('data.status.all', 2);
});

it('lists the providers with their last sync and counts', function () {
    config(['ai.providers.anthropic.key' => null]);
    ProviderModelSync::factory()->failed('The provider answered HTTP 500.')->create(['provider' => 'openai', 'created_at' => now()->subDay()]);
    ProviderModelSync::factory()->create(['provider' => 'openai', 'found_count' => 2]);
    ProviderModel::factory()->listed('openai', 'gpt-a')->create();
    ProviderModel::factory()->listed('openai', 'gpt-b')->recent()->create();

    $providers = collect($this->withHeaders($this->headers)->getJson(saUrl('models/discovery/providers'))->assertOk()->json('data'))->keyBy('provider');

    expect($providers['openai']['available'])->toBeTrue()
        ->and($providers['openai']['last_sync']['status'])->toBe('succeeded')
        ->and($providers['openai']['last_sync']['found'])->toBe(2)
        ->and($providers['openai']['counts'])->toMatchArray(['total' => 2, 'available' => 2, 'new' => 1, 'linked' => 0])
        ->and($providers['anthropic']['available'])->toBeFalse()
        ->and($providers['openrouter']['available'])->toBeTrue();
});

it('lists sync and import history', function () {
    ProviderModelSync::factory()->create(['provider' => 'openai']);
    ProviderModelSync::factory()->create(['provider' => 'groq']);
    $import = ProviderModelImport::factory()->create(['results' => [['outcome' => 'created']]]);

    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/syncs?provider=groq'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.provider', 'groq');

    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/imports'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $import->id)
        ->assertJsonMissingPath('data.0.results');

    $this->withHeaders($this->headers)->getJson(saUrl("models/discovery/imports/{$import->id}"))
        ->assertOk()
        ->assertJsonPath('data.results.0.outcome', 'created');
});

it('never puts a key in any discovery response', function () {
    AiEndpoint::factory()->create(['slug' => 'my-vllm', 'api_key' => 'endpoint-supersecret']);
    ProviderModelSync::factory()->failed('Bearer [redacted]')->create(['provider' => 'my-vllm']);
    $model = ProviderModel::factory()->listed('my-vllm', 'qwen')->create();

    $bodies = collect(['models/discovery/providers', 'models/discovery/models?status=all', "models/discovery/models/{$model->id}", 'models/discovery/syncs', 'models/discovery/facets'])
        ->map(fn (string $path): string => $this->withHeaders($this->headers)->getJson(saUrl($path))->assertOk()->getContent())
        ->implode("\n");

    expect($bodies)->not->toContain('sk-platform-secret-openai')
        ->and($bodies)->not->toContain('endpoint-supersecret');
});
