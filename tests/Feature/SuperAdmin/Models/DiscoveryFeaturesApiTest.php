<?php

use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelPrice;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelImportRule;
use App\Models\Ai\ProviderModelPriceChange;
use App\Models\Ai\ProviderModelSavedFilter;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use App\Services\Ai\Discovery\ProviderModelSyncer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const FEATURE_REASON = 'Keeping the catalog current this week';

beforeEach(function () {
    config(['ai.providers.openrouter.key' => 'sk-or-platform', 'ai.providers.groq.key' => 'gsk_platform', 'billing.model_prices' => []]);

    $this->owner = superAdmin(SuperAdminRole::Owner);
    $this->headers = superAdminHeaders($this->owner);
});

/**
 * A catalog entry with one route, and the staged model behind it.
 */
function sellingModel(string $provider = 'openrouter', string $modelId = 'qwen/qwen3-32b', array $catalog = []): ProviderModel
{
    $entry = ModelCatalog::factory()->create(['slug' => 'qwen3-32b', ...$catalog]);
    ModelRoute::factory()->forCatalog($entry)->create(['execution_provider' => $provider, 'execution_model_id' => $modelId]);

    return ProviderModel::factory()->listed($provider, $modelId)->linkedTo($entry)->create([
        'canonical_key' => 'qwen3-32b',
        'pricing' => ['input' => 1, 'output' => 2, 'cache_read' => null, 'cache_write' => null],
    ]);
}

describe('price change watch', function () {
    it('records a provider price change and alerts when the catalog sells the model', function () {
        Log::spy();
        Http::preventStrayRequests();
        $sold = sellingModel();
        Http::fake(['https://openrouter.ai/api/v1/models' => Http::response(['data' => [[
            'id' => 'qwen/qwen3-32b', 'pricing' => ['prompt' => '0.0000015', 'completion' => '0.000002'],
        ]]])]);

        $run = app(ProviderModelSyncer::class)->sync('openrouter', 'manual');

        $change = ProviderModelPriceChange::query()->sole();

        expect($run->price_changed_count)->toBe(1)
            ->and($change->provider_model_id)->toBe($sold->id)
            ->and($change->model_catalog_id)->toBe($sold->model_catalog_id)
            ->and($change->old_pricing['input'])->toEqual(1)
            ->and($change->new_pricing['input'])->toEqual(1.5)
            ->and($change->change_ratio)->toBe(0.5);

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['event'] === 'provider_model_price_changed'
            && $context['changes'][0]['change_pct'] === 50.0);
    });

    it('does not count a price that was only borrowed from another provider', function () {
        Http::preventStrayRequests();
        ProviderModel::factory()->listed('groq', 'qwen3-32b')->create([
            'pricing' => ['input' => 1, 'output' => 2], 'enriched_from' => ['pricing' => 'openrouter'], 'fingerprint' => 'stale',
        ]);
        Http::fake(['https://api.groq.com/openai/v1/models' => Http::response(['data' => [['id' => 'qwen3-32b', 'context_window' => 8192]]])]);

        app(ProviderModelSyncer::class)->sync('groq', 'manual');

        expect(ProviderModelPriceChange::query()->count())->toBe(0);
    });

    it('lists open changes with the price book\'s current price, and marks them reviewed', function () {
        $sold = sellingModel();
        ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);
        $change = ProviderModelPriceChange::factory()->forModel($sold)->create();
        ProviderModelPriceChange::factory()->acknowledged()->create();

        $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/price-changes'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.change_pct', 50)
            ->assertJsonPath('data.0.catalog.slug', 'qwen3-32b')
            ->assertJsonPath('data.0.our_price.input', 1);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/price-changes/acknowledge'), ['ids' => [$change->id], 'reason' => FEATURE_REASON])
            ->assertOk()
            ->assertJsonPath('data.count', 1);

        expect($change->refresh()->acknowledged_by)->toBe($this->owner->id);
    });
});

describe('compare', function () {
    it('lines up every provider of a model with its price, route and margin, and marks the cheapest', function () {
        $sold = sellingModel();
        ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);
        ProviderModel::factory()->listed('groq', 'qwen3-32b')->create(['canonical_key' => 'qwen3-32b', 'pricing' => ['input' => 0.29, 'output' => 0.59]]);

        $response = $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/compare?canonical_key=qwen3-32b'))->assertOk();
        $rows = collect($response->json('data.rows'))->keyBy('provider');

        expect($response->json('data.catalog.slug'))->toBe('qwen3-32b')
            ->and($rows['openrouter']['route']['position'])->toBe(1)
            ->and($rows['openrouter']['price']['source'])->toBe('price_book')
            ->and($rows['groq']['route'])->toBeNull()
            ->and($rows['groq']['price']['source'])->toBe('provider_list')
            ->and($rows['groq']['cheapest'])->toBeTrue()
            ->and($rows['openrouter']['cheapest'])->toBeFalse()
            ->and($rows['groq']['margin']['credits_per_message'])->toBeGreaterThan(0);
    });

    it('puts a route first, keeping the others in order', function () {
        $sold = sellingModel();
        $catalog = $sold->modelCatalog;
        $second = ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'groq', 'execution_model_id' => 'qwen3-32b', 'priority' => 5]);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/compare/make-first'), ['route_id' => $second->id, 'reason' => FEATURE_REASON])->assertOk();

        expect($catalog->routes()->pluck('execution_provider')->all())->toBe(['groq', 'openrouter']);
    });

    it('returns 409 for an internal model\'s routes', function () {
        $sold = sellingModel(catalog: ['is_internal' => true]);
        $route = $sold->modelCatalog->routes()->first();

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/compare/make-first'), ['route_id' => $route->id, 'reason' => FEATURE_REASON])->assertConflict();
    });
});

describe('go live', function () {
    it('imports, switches the route on and switches the model on, for a verified price', function () {
        $model = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();
        ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/go-live'), ['ids' => [$model->id], 'reason' => FEATURE_REASON])
            ->assertOk()
            ->assertJsonPath('data.live', 1)
            ->assertJsonPath('data.results.0.outcome', 'live');

        $catalog = ModelCatalog::query()->sole();

        expect($catalog->is_active)->toBeTrue()
            ->and($catalog->routes()->sole()->is_enabled)->toBeTrue()
            ->and(SuperAdminAuditLog::query()->where('reason', 'like', '%[go live]%')->pluck('action')->all())->toContain('models.created', 'models.updated');
    });

    it('switches on a model already in the catalog', function () {
        $sold = sellingModel(catalog: ['is_active' => false]);
        $sold->modelCatalog->routes()->update(['is_enabled' => false]);
        ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/go-live'), ['ids' => [$sold->id], 'reason' => FEATURE_REASON])->assertJsonPath('data.live', 1);

        expect($sold->modelCatalog->refresh()->is_active)->toBeTrue()
            ->and($sold->modelCatalog->routes()->sole()->is_enabled)->toBeTrue();
    });

    it('skips a model whose price is not verified', function () {
        $model = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();
        ModelPrice::factory()->unverified()->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/go-live'), ['ids' => [$model->id], 'reason' => FEATURE_REASON])
            ->assertJsonPath('data.skipped', 1)
            ->assertJsonPath('data.results.0.message', 'price_not_verified');

        expect(ModelCatalog::query()->count())->toBe(0);
    });

    it('returns 403 to a role that cannot manage models', function () {
        $model = ProviderModel::factory()->create();

        $this->withHeaders(superAdminHeaders(superAdmin(SuperAdminRole::Finance)))
            ->postJson(saUrl('models/discovery/go-live'), ['ids' => [$model->id], 'reason' => FEATURE_REASON])
            ->assertForbidden();
    });
});

describe('gone models', function () {
    it('suggests the same model at providers that still list it', function () {
        $gone = sellingModel();
        $gone->forceFill(['missing_since' => now()->subDays(3)])->save();
        $groq = ProviderModel::factory()->listed('groq', 'qwen3-32b')->create(['canonical_key' => 'qwen3-32b']);
        ProviderModel::factory()->listed('together', 'qwen/qwen3-32b')->missing()->create(['canonical_key' => 'qwen3-32b']);

        $this->withHeaders($this->headers)->getJson(saUrl("models/discovery/models/{$gone->id}/replacements"))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $groq->id);
    });

    it('swaps in a replacement route and switches the gone one off', function () {
        $gone = sellingModel();
        $gone->forceFill(['missing_since' => now()->subDays(3)])->save();
        $groq = ProviderModel::factory()->listed('groq', 'qwen3-32b')->create(['canonical_key' => 'qwen3-32b']);
        ModelPrice::factory()->priced(0.3, 0.6)->create(['provider' => 'groq', 'model_id' => 'qwen3-32b']);

        $this->withHeaders($this->headers)->postJson(saUrl("models/discovery/models/{$gone->id}/replace"), ['replacement_id' => $groq->id, 'reason' => FEATURE_REASON])->assertOk();

        $routes = $gone->modelCatalog->routes()->get()->keyBy('execution_provider');

        expect($routes['groq']->is_enabled)->toBeTrue()
            ->and($routes['openrouter']->is_enabled)->toBeFalse()
            ->and($groq->refresh()->model_catalog_id)->toBe($gone->model_catalog_id);
    });

    it('returns 409 for a model that is still listed', function () {
        $listed = sellingModel();
        $groq = ProviderModel::factory()->listed('groq', 'qwen3-32b')->create(['canonical_key' => 'qwen3-32b']);

        $this->withHeaders($this->headers)->postJson(saUrl("models/discovery/models/{$listed->id}/replace"), ['replacement_id' => $groq->id, 'reason' => FEATURE_REASON])->assertConflict();
    });
});

describe('auto-import rules', function () {
    it('saves a rule that never switches routes on', function () {
        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/rules'), [
            'name' => 'New Anthropic models', 'filter' => ['brand' => ['anthropic'], 'status' => 'all'], 'options' => ['mode' => 'auto', 'enable_routes' => true], 'reason' => FEATURE_REASON,
        ])->assertCreated()->assertJsonPath('data.created_by', $this->owner->name);

        $rule = ProviderModelImportRule::query()->sole();

        expect($rule->filter)->toBe(['brand' => ['anthropic']])
            ->and($rule->options)->not->toHaveKey('enable_routes')
            ->and(SuperAdminAuditLog::query()->where('action', 'models.discovery.rule.created')->exists())->toBeTrue();
    });

    it('returns 403 when a rule asks for prices without the prices ability', function () {
        $this->withHeaders(superAdminHeaders(superAdmin(SuperAdminRole::Operator)))->postJson(saUrl('models/discovery/rules'), [
            'name' => 'With prices', 'filter' => ['brand' => ['anthropic']], 'options' => ['import_prices' => true], 'reason' => FEATURE_REASON,
        ])->assertForbidden();
    });

    it('applies a rule now to everything it matches, switched off', function () {
        $rule = ProviderModelImportRule::factory()->create(['super_admin_id' => $this->owner->id]);
        ProviderModel::factory()->openrouter('anthropic/claude-new')->create(['brand' => 'anthropic']);
        ProviderModel::factory()->openrouter('qwen/other')->create(['brand' => 'qwen']);

        $this->withHeaders($this->headers)->postJson(saUrl("models/discovery/rules/{$rule->id}/run"))->assertOk()->assertJsonPath('data.created', 1);

        expect(ModelCatalog::query()->sole()->is_active)->toBeFalse()
            ->and(ModelRoute::query()->sole()->is_enabled)->toBeFalse()
            ->and($rule->refresh()->last_imported)->toBe(1);
    });

    it('applies rules after a scheduled run to the models it found for the first time only', function () {
        Http::preventStrayRequests();
        foreach (array_keys(config('ai.providers')) as $provider) {
            config(["ai.providers.{$provider}.key" => null]);
        }
        ProviderModelImportRule::factory()->create(['super_admin_id' => $this->owner->id]);
        ProviderModel::factory()->openrouter('anthropic/claude-old')->create(['brand' => 'anthropic']);
        Http::fake(['https://openrouter.ai/api/v1/models' => Http::response(['data' => [
            ['id' => 'anthropic/claude-old'],
            ['id' => 'anthropic/claude-brand-new', 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']],
        ]])]);

        $this->artisan('models:discover', ['--now' => true, '--trigger' => 'schedule'])->assertSuccessful();

        expect(ModelRoute::query()->pluck('execution_model_id')->all())->toBe(['anthropic/claude-brand-new']);
    });
});

describe('saved filters', function () {
    it('saves a filter the team can see with how many models match', function () {
        ProviderModel::factory()->create(['context_window' => 200000]);

        $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/saved-filters'), ['name' => 'Long context', 'filters' => ['min_context' => 100000, 'sort' => 'context']])->assertCreated();

        $this->withHeaders(superAdminHeaders(superAdmin(SuperAdminRole::Viewer)))->getJson(saUrl('models/discovery/saved-filters'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Long context')
            ->assertJsonPath('data.0.count', 1);
    });

    it('lets an admin delete their own filter but not someone else\'s', function () {
        $viewer = superAdmin(SuperAdminRole::Viewer);
        $mine = ProviderModelSavedFilter::factory()->create(['super_admin_id' => $viewer->id]);
        $theirs = ProviderModelSavedFilter::factory()->create(['super_admin_id' => $this->owner->id]);
        $headers = superAdminHeaders($viewer);

        $this->withHeaders($headers)->deleteJson(saUrl("models/discovery/saved-filters/{$theirs->id}"))->assertForbidden();
        $this->withHeaders($headers)->deleteJson(saUrl("models/discovery/saved-filters/{$mine->id}"))->assertNoContent();
    });
});

it('sends a weekly digest of what changed', function () {
    Log::spy();
    ProviderModel::factory()->recent()->create();
    ProviderModelPriceChange::factory()->forModel(sellingModel())->create();

    $this->artisan('models:discovery-digest')->expectsOutputToContain('1 new chat model(s), 1 open price change(s)')->assertSuccessful();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['event'] === 'provider_models_digest'
        && $context['price_changes']['on_catalog'] === 1);
});
