<?php

use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\Ai\ProviderModelSyncStatus;
use App\Models\Ai\ProviderModel;
use App\Services\Ai\Discovery\ProviderModelSyncer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const OPENROUTER_LIST = 'https://openrouter.ai/api/v1/models';
const OPENAI_LIST = 'https://api.openai.com/v1/models';

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.openai.key' => 'sk-platform-openai-key']);
});

/**
 * @param  list<array<string, mixed>>  $models
 */
function fakeOpenAiList(array $models): void
{
    Http::fake([OPENAI_LIST => Http::response(['data' => $models])]);
}

function syncProvider(string $provider = 'openai')
{
    return app(ProviderModelSyncer::class)->sync($provider, 'manual');
}

it('stages every model on the first sync', function () {
    Http::fake([OPENROUTER_LIST => Http::response(discoveryFixture('openrouter'))]);

    $run = syncProvider('openrouter');

    expect($run->status)->toBe(ProviderModelSyncStatus::Succeeded)
        ->and($run->found_count)->toBe(3)
        ->and($run->new_count)->toBe(3)
        ->and(ProviderModel::query()->where('provider', 'openrouter')->count())->toBe(3);

    $haiku = ProviderModel::query()->where('model_id', 'anthropic/claude-haiku-4.5')->sole();

    expect($haiku->canonical_key)->toBe('claude-haiku-4-5')
        ->and($haiku->pricing)->toBe(['input' => 1, 'output' => 5, 'cache_read' => 0.1, 'cache_write' => 1.25])
        ->and($haiku->capabilities['tool_use'])->toBeTrue()
        ->and($haiku->first_seen_at)->not->toBeNull();
});

it('writes nothing new when the list has not changed', function () {
    Http::fake([OPENROUTER_LIST => Http::response(discoveryFixture('openrouter'))]);
    syncProvider('openrouter');
    $before = ProviderModel::query()->pluck('updated_at', 'model_id');

    $this->travel(1)->hours();
    $run = syncProvider('openrouter');

    expect($run->new_count)->toBe(0)
        ->and($run->changed_count)->toBe(0)
        ->and(ProviderModel::query()->pluck('updated_at', 'model_id')->map->toIso8601String()->all())
        ->toBe($before->map->toIso8601String()->all());
});

it('counts a model whose price changed, and keeps when it was first seen', function () {
    $list = discoveryFixture('openrouter');
    Http::fakeSequence(OPENROUTER_LIST)->push($list)->push(tap($list, function (array &$list): void {
        $list['data'][0]['pricing']['prompt'] = '0.000002';
    }));
    syncProvider('openrouter');
    $firstSeen = ProviderModel::query()->where('model_id', 'anthropic/claude-haiku-4.5')->value('first_seen_at');

    $this->travel(1)->days();
    $run = syncProvider('openrouter');
    $haiku = ProviderModel::query()->where('model_id', 'anthropic/claude-haiku-4.5')->sole();

    expect($run->changed_count)->toBe(1)
        ->and($haiku->pricing['input'])->toEqual(2)
        ->and($haiku->first_seen_at->toIso8601String())->toBe(Carbon::parse($firstSeen)->toIso8601String());
});

it('marks a model missing when the list drops it, and clears that when it returns', function () {
    Http::fake([OPENAI_LIST => Http::sequence()
        ->push(['data' => [['id' => 'gpt-a'], ['id' => 'gpt-b']]])
        ->push(['data' => [['id' => 'gpt-a']]])
        ->push(['data' => [['id' => 'gpt-a'], ['id' => 'gpt-b']]])]);
    syncProvider();

    $dropped = syncProvider();
    $missingSince = ProviderModel::query()->where('model_id', 'gpt-b')->value('missing_since');

    $returned = syncProvider();

    expect($dropped->missing_count)->toBe(1)
        ->and($missingSince)->not->toBeNull()
        ->and($returned->missing_count)->toBe(0)
        ->and(ProviderModel::query()->where('model_id', 'gpt-b')->value('missing_since'))->toBeNull();
});

it('leaves staged models alone and records a key-free error when the fetch fails', function () {
    Log::spy();
    ProviderModel::factory()->listed('openai', 'gpt-a')->create();
    Http::fake([OPENAI_LIST => Http::response(['error' => 'bad key sk-platform-openai-key'], 500)]);

    $run = syncProvider();

    expect($run->status)->toBe(ProviderModelSyncStatus::Failed)
        ->and($run->error)->not->toContain('sk-platform-openai-key')
        ->and($run->error)->toContain('[redacted]')
        ->and(ProviderModel::query()->where('model_id', 'gpt-a')->value('missing_since'))->toBeNull();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['event'] === 'provider_sync_failed'
        && ! str_contains(json_encode($context), 'sk-platform-openai-key'));
});

it('links staged models to the catalog routes that already use them, and unlinks removed ones', function () {
    $catalog = ModelCatalog::factory()->create();
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-a']);
    $stale = ProviderModel::factory()->listed('openai', 'gpt-b')->linkedTo($catalog)->create();
    fakeOpenAiList([['id' => 'gpt-a'], ['id' => 'gpt-b']]);

    syncProvider();

    expect(ProviderModel::query()->where('model_id', 'gpt-a')->value('model_catalog_id'))->toBe($catalog->id)
        ->and($stale->refresh()->model_catalog_id)->toBeNull();
});

it('fills only what a provider leaves out from OpenRouter, and says so', function () {
    ProviderModel::factory()->openrouter('anthropic/claude-haiku-4.5')->create(['context_window' => 200000]);
    ProviderModel::factory()->listed('anthropic', 'claude-haiku-4-5-20251001')->create(['context_window' => 180000, 'capabilities' => null, 'pricing' => null]);

    app(ProviderModelSyncer::class)->enrich();

    $direct = ProviderModel::query()->where('provider', 'anthropic')->sole();

    expect($direct->context_window)->toBe(180000)
        ->and($direct->capabilities['tool_use'])->toBeTrue()
        ->and($direct->pricing['input'])->toEqual(1)
        ->and($direct->enriched_from)->toBe(['capabilities' => 'openrouter', 'pricing' => 'openrouter'])
        ->and($direct->hasReportedPricing())->toBeFalse();
});

it('never changes what end users can pick', function () {
    $catalog = ModelCatalog::factory()->create(['is_active' => true]);
    ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-a']);
    $before = [ModelCatalog::query()->get()->toArray(), ModelRoute::query()->get()->toArray()];
    fakeOpenAiList([['id' => 'gpt-a'], ['id' => 'gpt-new']]);

    syncProvider();

    expect([ModelCatalog::query()->get()->toArray(), ModelRoute::query()->get()->toArray()])->toBe($before);
});
