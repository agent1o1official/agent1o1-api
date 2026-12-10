<?php

use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\Ai\ProviderModelSyncStatus;
use App\Jobs\Ai\EnrichProviderModelsJob;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelSync;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Http::preventStrayRequests();

    // Only OpenRouter (no key needed) and OpenAI can be listed in these tests.
    foreach (array_keys(config('ai.providers')) as $provider) {
        config(["ai.providers.{$provider}.key" => null]);
    }

    config(['ai.providers.openai.key' => 'sk-platform']);
});

it('reads every listable provider inline and prints what each held', function () {
    Http::fake([
        'https://openrouter.ai/api/v1/models' => Http::response(discoveryFixture('openrouter')),
        'https://api.openai.com/v1/models' => Http::response(discoveryFixture('openai')),
    ]);

    $this->artisan('models:discover', ['--now' => true])
        ->expectsTable(['Provider', 'Status', 'Found', 'New', 'Changed', 'Missing', 'Error'], [
            ['openrouter', 'succeeded', 3, 3, 0, 0, ''],
            ['openai', 'succeeded', 4, 4, 0, 0, ''],
        ])
        ->assertSuccessful();

    expect(ProviderModel::query()->count())->toBe(7);
});

it('fails when a provider could not be read, after reading the rest', function () {
    Sleep::fake();
    Http::fake([
        'https://openrouter.ai/api/v1/models' => Http::response(discoveryFixture('openrouter')),
        'https://api.openai.com/v1/models' => Http::response([], 503),
    ]);

    $this->artisan('models:discover', ['--now' => true])->assertFailed();

    expect(ProviderModelSync::query()->where('provider', 'openai')->value('status'))->toBe(ProviderModelSyncStatus::Failed)
        ->and(ProviderModel::query()->where('provider', 'openrouter')->count())->toBe(3);
});

it('queues one sync per provider, then enrichment', function () {
    Bus::fake();

    $this->artisan('models:discover')->expectsOutputToContain('Queued 2 provider(s): openrouter, openai.')->assertSuccessful();

    Bus::assertChained([
        Bus::chainedBatch(fn ($batch): bool => $batch->jobs->count() === 2),
        EnrichProviderModelsJob::class,
    ]);
    expect(ProviderModelSync::query()->where('status', ProviderModelSyncStatus::Queued)->count())->toBe(2);
});

it('does not queue a provider that is already being read', function () {
    Bus::fake();
    ProviderModelSync::factory()->running()->create(['provider' => 'openai']);

    $this->artisan('models:discover', ['provider' => 'openai'])->expectsOutputToContain('none (all already running)')->assertSuccessful();

    Bus::assertNothingDispatched();
});

it('rejects a provider it cannot list', function () {
    $this->artisan('models:discover', ['provider' => 'nope'])->expectsOutputToContain('no model list source for [nope]')->assertFailed();
});

it('alerts after a scheduled run on new chat models and on linked models gone from their list', function () {
    Log::spy();
    $catalog = ModelCatalog::factory()->create(['slug' => 'gpt-gone']);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-gone']);
    ProviderModel::factory()->listed('openai', 'gpt-gone')->linkedTo($catalog)->missing(3)->create();
    Http::fake([
        'https://openrouter.ai/api/v1/models' => Http::response(['data' => []]),
        'https://api.openai.com/v1/models' => Http::response(['data' => [['id' => 'gpt-new'], ['id' => 'text-embedding-new']]]),
    ]);

    $this->artisan('models:discover', ['--now' => true, '--trigger' => 'schedule'])->assertSuccessful();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['event'] === 'provider_models_new'
        && $context['counts'] === ['openai' => 1]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['event'] === 'provider_model_missing'
        && $context['models'][0]['catalog_slug'] === 'gpt-gone');
});
