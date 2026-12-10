<?php

use Agent1o1\Inference\Enums\ModelPriceSource;
use Agent1o1\Inference\Enums\ModelPriceStatus;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelPrice;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\Ai\ProviderModelKind;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Jobs\Ai\ImportProviderModelsJob;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelImport;
use App\Models\Ai\ProviderModelSync;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const IMPORT_REASON = 'Adding the new releases to the catalog';

beforeEach(function () {
    config(['ai.providers.openrouter.key' => 'sk-or-platform', 'billing.model_prices' => []]);

    $this->owner = superAdmin(SuperAdminRole::Owner);
    $this->headers = superAdminHeaders($this->owner);
});

/**
 * @param  array<string, mixed>  $body
 */
function importModels(array $body, ?array $headers = null)
{
    return test()->withHeaders($headers ?? test()->headers)->postJson(saUrl('models/discovery/import'), ['reason' => IMPORT_REASON, ...$body]);
}

it('previews what an import would do without writing anything', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'claude-haiku']);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'anthropic', 'execution_model_id' => 'claude-haiku-4-5-20251001']);
    $match = ProviderModel::factory()->openrouter('anthropic/claude-haiku-4.5')->create();
    $fresh = ProviderModel::factory()->openrouter('qwen/qwen3.6-72b')->create(['display_name' => 'Qwen3.6 72B']);
    $image = ProviderModel::factory()->openrouter('openai/dall-e-4')->kind(ProviderModelKind::Image)->create();
    $before = [ModelCatalog::query()->count(), ModelRoute::query()->count(), ModelPrice::query()->count()];

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/import/preview'), ['ids' => [$match->id, $fresh->id, $image->id]])
        ->assertOk()
        ->assertJsonPath('data.total', 3)
        ->assertJsonPath('data.create.0.slug', 'qwen3-6-72b')
        ->assertJsonPath('data.create.0.display_name', 'Qwen3.6 72B')
        ->assertJsonPath('data.attach.0.catalog.slug', 'claude-haiku')
        ->assertJsonPath('data.skip.0.reason', 'not_chat');

    expect([ModelCatalog::query()->count(), ModelRoute::query()->count(), ModelPrice::query()->count()])->toBe($before)
        ->and(SuperAdminAuditLog::query()->where('action', 'like', 'models.%')->count())->toBe(0);
});

it('creates a switched-off entry with a disabled route and an unverified list price', function () {
    $model = ProviderModel::factory()->openrouter('qwen/qwen3.6-72b')->create([
        'display_name' => 'Qwen3.6 72B', 'brand' => 'qwen', 'context_window' => 131072,
        'pricing' => ['input' => 0.3, 'output' => 1.2, 'cache_read' => null, 'cache_write' => null],
    ]);

    importModels(['ids' => [$model->id]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('data.created', 1)
        ->assertJsonPath('data.results.0.outcome', 'created');

    $catalog = ModelCatalog::query()->where('slug', 'qwen3-6-72b')->sole();
    $route = $catalog->routes()->sole();
    $price = ModelPrice::query()->where('provider', 'openrouter')->where('model_id', 'qwen/qwen3.6-72b')->sole();

    expect($catalog->is_active)->toBeFalse()
        ->and($catalog->display_name)->toBe('Qwen3.6 72B')
        ->and($catalog->brand)->toBe('qwen')
        ->and($catalog->capabilities)->toMatchArray(['context_window' => 131072, 'tool_use' => true, 'vision' => true])
        ->and($route->execution_provider)->toBe('openrouter')
        ->and($route->execution_model_id)->toBe('qwen/qwen3.6-72b')
        ->and($route->is_enabled)->toBeFalse()
        ->and($price->status)->toBe(ModelPriceStatus::Unverified)
        ->and($price->source)->toBe(ModelPriceSource::ProviderList)
        ->and($price->input_per_mtok)->toBe(0.3)
        ->and($model->refresh()->model_catalog_id)->toBe($catalog->id);
});

it('attaches to the matching entry instead of making a duplicate', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'claude-haiku']);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'anthropic', 'execution_model_id' => 'claude-haiku-4-5-20251001']);
    $model = ProviderModel::factory()->openrouter('anthropic/claude-haiku-4.5')->create();

    importModels(['ids' => [$model->id]])->assertCreated()->assertJsonPath('data.attached', 1);

    expect(ModelCatalog::query()->count())->toBe(1)
        ->and($catalog->routes()->pluck('execution_model_id')->all())->toContain('anthropic/claude-haiku-4.5');
});

it('makes one entry for the same model from two providers in one import', function () {
    $openrouter = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();
    $groq = ProviderModel::factory()->listed('groq', 'qwen3-32b')->create();

    importModels(['ids' => [$openrouter->id, $groq->id]])->assertCreated()
        ->assertJsonPath('data.created', 1)
        ->assertJsonPath('data.attached', 1);

    expect(ModelCatalog::query()->count())->toBe(1)
        ->and(ModelCatalog::query()->sole()->routes()->count())->toBe(2);
});

it('attaches every selected model to the entry named', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'house-model']);
    $models = ProviderModel::factory()->count(2)->create();

    importModels(['ids' => $models->pluck('id')->all(), 'options' => ['mode' => 'attach', 'attach_to' => $catalog->id]])
        ->assertCreated()
        ->assertJsonPath('data.attached', 2);

    expect($catalog->routes()->count())->toBe(2);
});

it('requires a target when attaching', function () {
    $model = ProviderModel::factory()->create();

    importModels(['ids' => [$model->id], 'options' => ['mode' => 'attach']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['options.attach_to']);
});

it('skips a model that is already linked', function () {
    $catalog = ModelCatalog::factory()->create();
    $model = ProviderModel::factory()->linkedTo($catalog)->create();

    importModels(['ids' => [$model->id]])->assertCreated()
        ->assertJsonPath('data.skipped', 1)
        ->assertJsonPath('data.results.0.message', 'already_linked');
});

it('skips a custom slug another model already has', function () {
    ModelCatalog::factory()->create(['slug' => 'taken']);
    $model = ProviderModel::factory()->create();

    importModels(['ids' => [$model->id], 'options' => ['mode' => 'create', 'slugs' => [$model->id => 'taken']]])
        ->assertCreated()
        ->assertJsonPath('data.results.0.message', 'slug_taken_by_other_model');
});

it('gives a created entry a free slug when its own is taken', function () {
    ModelCatalog::factory()->create(['slug' => 'gpt-x']);
    $model = ProviderModel::factory()->listed('openai', 'gpt-x')->create();

    importModels(['ids' => [$model->id], 'options' => ['mode' => 'create']])->assertCreated();

    expect(ModelCatalog::query()->where('slug', 'gpt-x-2')->exists())->toBeTrue();
});

it('never touches an existing price', function () {
    ModelPrice::factory()->priced(9, 9)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);
    $model = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();

    importModels(['ids' => [$model->id]])->assertCreated();

    $price = ModelPrice::query()->where('model_id', 'qwen/qwen3-32b')->sole();

    expect($price->input_per_mtok)->toBe(9.0)
        ->and($price->isVerified())->toBeTrue();
});

it('does not put a price borrowed from another provider in the price book', function () {
    $model = ProviderModel::factory()->listed('groq', 'qwen3-32b')->create([
        'pricing' => ['input' => 1, 'output' => 2, 'cache_read' => null, 'cache_write' => null],
        'enriched_from' => ['pricing' => 'openrouter'],
    ]);

    importModels(['ids' => [$model->id]])->assertCreated()->assertJsonPath('data.created', 1);

    expect(ModelPrice::query()->count())->toBe(0);
});

it('records a failed outcome for a route the platform cannot run, and imports the rest', function () {
    config(['ai.providers.verboo.key' => null]);
    $unrunnable = ProviderModel::factory()->listed('verboo', 'v-model')->create();
    $runnable = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create(['pricing' => null]);

    importModels(['ids' => [$unrunnable->id, $runnable->id], 'options' => ['enable_routes' => true]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'partially_failed')
        ->assertJsonPath('data.failed', 1)
        ->assertJsonPath('data.created', 1);

    $failed = collect(ProviderModelImport::query()->sole()->results)->firstWhere('outcome', 'failed');

    expect($failed['message'])->toContain('The platform has no key for [verboo]')
        ->and(ModelCatalog::query()->count())->toBe(1)
        ->and(ModelRoute::query()->sole()->is_enabled)->toBeTrue()
        ->and($unrunnable->refresh()->model_catalog_id)->toBeNull();
});

it('returns 403 when an admin without the prices ability asks to import prices', function () {
    $model = ProviderModel::factory()->create();
    $operator = superAdminHeaders(superAdmin(SuperAdminRole::Operator));

    importModels(['ids' => [$model->id], 'options' => ['import_prices' => true]], $operator)->assertForbidden();
});

it('leaves prices out by default for an admin without the prices ability', function () {
    $model = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();

    importModels(['ids' => [$model->id]], superAdminHeaders(superAdmin(SuperAdminRole::Operator)))->assertCreated();

    expect(ModelPrice::query()->count())->toBe(0)
        ->and(ModelCatalog::query()->count())->toBe(1);
});

it('returns 403 on every write to a role that can only read', function (string $path) {
    $model = ProviderModel::factory()->create();

    $this->withHeaders(superAdminHeaders(superAdmin(SuperAdminRole::Viewer)))
        ->postJson(saUrl($path), ['ids' => [$model->id], 'reason' => IMPORT_REASON])
        ->assertForbidden();
})->with(['models/discovery/import', 'models/discovery/import/preview', 'models/discovery/ignore', 'models/discovery/unignore', 'models/discovery/sync', 'models/discovery/providers/openai/sync']);

it('imports everything the list filter shows, and nothing else', function () {
    ProviderModel::factory()->listed('groq', 'llama-a')->create();
    ProviderModel::factory()->listed('groq', 'llama-b')->create();
    ProviderModel::factory()->listed('openai', 'gpt-a')->create();
    ProviderModel::factory()->listed('groq', 'embed-a')->kind(ProviderModelKind::Embedding)->create();

    $listed = array_column($this->withHeaders($this->headers)->getJson(saUrl('models/discovery/models?provider[]=groq'))->json('data'), 'model_id');

    importModels(['filter' => ['provider' => ['groq']]])->assertCreated()->assertJsonPath('data.total', 2);

    expect(ModelRoute::query()->orderBy('execution_model_id')->pluck('execution_model_id')->all())->toBe(collect($listed)->sort()->values()->all());
});

it('requires exactly one of ids and filter', function () {
    $model = ProviderModel::factory()->create();

    importModels([])->assertUnprocessable()->assertJsonValidationErrors(['ids', 'filter']);
    importModels(['ids' => [$model->id], 'filter' => ['provider' => ['openai']]])->assertUnprocessable()->assertJsonValidationErrors(['ids']);
});

it('requires a reason', function () {
    $model = ProviderModel::factory()->create();

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/import'), ['ids' => [$model->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
});

it('rejects more models than one request may import', function () {
    config(['model_discovery.import.max_per_request' => 2]);
    ProviderModel::factory()->count(3)->create();

    importModels(['filter' => ['provider' => ['openai']]])->assertUnprocessable()->assertJsonValidationErrors(['selection']);
});

it('queues a large import in chunks, and counts progress as they run', function () {
    config(['model_discovery.import.sync_threshold' => 2, 'model_discovery.import.chunk' => 2]);
    $models = ProviderModel::factory()->count(5)->create();
    Queue::fake([ImportProviderModelsJob::class]);

    $response = importModels(['ids' => $models->pluck('id')->all()])
        ->assertAccepted()
        ->assertJsonPath('data.status', 'queued')
        ->assertJsonPath('data.total', 5);

    Queue::assertPushed(ImportProviderModelsJob::class, 3);

    Queue::pushed(ImportProviderModelsJob::class)->each(fn (ImportProviderModelsJob $job) => app()->call([$job, 'handle']));

    $this->withHeaders($this->headers)->getJson(saUrl('models/discovery/imports/'.$response->json('data.id')))
        ->assertOk()
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('data.processed', 5)
        ->assertJsonPath('data.created', 5)
        ->assertJsonPath('data.progress', 100);

    expect(ModelCatalog::query()->count())->toBe(5);
});

it('audits every change under the import, plus one summary', function () {
    $model = ProviderModel::factory()->openrouter('qwen/qwen3-32b')->create();

    $id = importModels(['ids' => [$model->id]])->assertCreated()->json('data.id');

    $actions = SuperAdminAuditLog::query()->where('reason', "[import {$id}] ".IMPORT_REASON)->pluck('action')->all();
    $summary = SuperAdminAuditLog::query()->where('action', 'models.discovery.imported')->sole();

    expect($actions)->toContain('models.created', 'models.route.added', 'models.price.set')
        ->and($summary->subject_id)->toBe($id)
        ->and($summary->after['created'])->toBe(1);
});

it('ignores and brings back models, with one audit entry each', function () {
    $models = ProviderModel::factory()->count(2)->create();
    $ids = $models->pluck('id')->all();

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/ignore'), ['ids' => $ids, 'reason' => IMPORT_REASON])
        ->assertOk()
        ->assertJsonPath('data.count', 2);

    expect(ProviderModel::query()->whereNotNull('ignored_at')->where('ignored_by', $this->owner->id)->count())->toBe(2)
        ->and(SuperAdminAuditLog::query()->where('action', 'models.discovery.ignored')->sole()->after['ids'])->toEqualCanonicalizing($ids);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/unignore'), ['filter' => ['status' => 'ignored'], 'reason' => IMPORT_REASON])
        ->assertOk()
        ->assertJsonPath('data.count', 2);

    expect(ProviderModel::query()->whereNotNull('ignored_at')->count())->toBe(0)
        ->and(SuperAdminAuditLog::query()->where('action', 'models.discovery.unignored')->count())->toBe(1);
});

it('syncs one provider in the background and returns 202 with its run', function () {
    Http::preventStrayRequests();
    Http::fake(['https://openrouter.ai/api/v1/models' => Http::response(discoveryFixture('openrouter'))]);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/providers/openrouter/sync'))
        ->assertAccepted()
        ->assertJsonPath('data.provider', 'openrouter')
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('data.trigger', 'manual')
        ->assertJsonPath('data.super_admin_id', $this->owner->id);

    expect(ProviderModel::query()->where('provider', 'openrouter')->count())->toBe(3);
});

it('returns 409 when the provider is already being read', function () {
    ProviderModelSync::factory()->running()->create(['provider' => 'openrouter']);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/providers/openrouter/sync'))->assertConflict();
});

it('returns 422 for a provider the platform has no key for, and 404 for an unknown one', function () {
    config(['ai.providers.mistral.key' => null]);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/providers/mistral/sync'))->assertUnprocessable();
    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/providers/nope/sync'))->assertNotFound();
});

it('syncs the providers asked for, then enriches', function () {
    config(['ai.providers.groq.key' => 'gsk_platform']);
    Http::preventStrayRequests();
    Http::fake([
        'https://openrouter.ai/api/v1/models' => Http::response(['data' => [[
            'id' => 'meta-llama/llama-3.3-70b-versatile', 'context_length' => 131072, 'pricing' => ['prompt' => '0.0000006', 'completion' => '0.0000008'],
        ]]]),
        'https://api.groq.com/openai/v1/models' => Http::response(['data' => [['id' => 'llama-3.3-70b-versatile']]]),
    ]);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/sync'), ['providers' => ['openrouter', 'groq']])
        ->assertAccepted()
        ->assertJsonCount(2, 'data');

    expect(ProviderModel::query()->where('provider', 'groq')->sole()->enriched_from)->toBe(['context_window' => 'openrouter', 'pricing' => 'openrouter']);
});

it('rejects syncing a provider that cannot be listed', function () {
    config(['ai.providers.mistral.key' => null]);

    $this->withHeaders($this->headers)->postJson(saUrl('models/discovery/sync'), ['providers' => ['mistral']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['providers.0']);
});
