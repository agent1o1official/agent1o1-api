<?php

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\CredentialRef;
use Agent1o1\Inference\Access\SeatContextRepository;
use Agent1o1\Inference\Enums\PlatformKeyUsage;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function () {
    // Production keeps these in Redis, which serializes every value and only
    // unserializes the classes in `cache.serializable_classes`. The array store
    // does the same only when asked to.
    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
});

it('reads the model catalog index back from the cache', function () {
    $catalog = ModelCatalog::factory()->create(['slug' => 'gpt-4o']);
    $route = ModelRoute::factory()->forCatalog($catalog)->create(['execution_provider' => 'openai', 'execution_model_id' => 'gpt-4o']);
    (new CatalogIndexRepository)->get();
    Exceptions::fake();

    $index = (new CatalogIndexRepository)->get();

    expect($index->entryIdForSlug('gpt-4o'))->toBe($catalog->id)
        ->and($index->route($route->id)?->modelId)->toBe('gpt-4o');
    Exceptions::assertNothingReported();
});

it('reads a workspace member\'s AI key context back from the cache', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $credential = AiProviderCredential::factory()->forWorkspace($workspace)->provider('anthropic')->create();
    app(SeatContextRepository::class)->for($workspace->id, $owner->id);
    Exceptions::fake();

    $context = (new SeatContextRepository)->for($workspace->id, $owner->id);

    expect($context->platformUsage)->toBeInstanceOf(PlatformKeyUsage::class)
        ->and($context->credentials)->toHaveCount(1)
        ->and($context->credentials[0])->toBeInstanceOf(CredentialRef::class)
        ->and($context->credentials[0]->id)->toBe($credential->id)
        ->and($context->credentials[0]->provider)->toBe('anthropic');
    Exceptions::assertNothingReported();
});
