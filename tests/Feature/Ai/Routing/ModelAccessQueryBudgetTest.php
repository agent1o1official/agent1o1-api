<?php

use Agent1o1\Inference\Access\SourceId;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * The performance budgets of the model access layer, counted in queries on
 * a warm cache in a fresh request (scoped instances dropped): a call on the
 * platform's keys reads nothing, one on a workspace key reads only that key,
 * the picker stays flat as the catalog grows, and choosing a source is cheap.
 */
function queriesDuring(Closure $callback): int
{
    app()->forgetScopedInstances();
    $count = 0;
    DB::listen(function () use (&$count): void {
        $count++;
    });

    $callback();

    return $count;
}

function catalogOf(int $models): ModelCatalog
{
    $first = null;

    foreach (range(1, $models) as $i) {
        $entry = ModelCatalog::factory()->create(['slug' => "model-{$i}", 'brand' => 'anthropic']);
        $entry->routes()->create(['execution_provider' => 'anthropic', 'execution_model_id' => "claude-{$i}", 'priority' => 0]);
        $entry->routes()->create(['execution_provider' => 'openrouter', 'execution_model_id' => "anthropic/claude-{$i}", 'priority' => 1]);
        $first ??= $entry;
    }

    return $first;
}

beforeEach(function () {
    config(['ai.providers.anthropic.key' => 'platform-anthropic-key', 'ai.providers.openrouter.key' => 'platform-openrouter-key']);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->chain = ['anthropic' => 'claude-1', 'openrouter' => 'anthropic/claude-1'];
    $this->apply = fn () => app(ByokProviderRegistrar::class)->apply($this->chain, null, $this->workspace->id, $this->owner->id);
});

it('reads nothing for a call on the platform\'s keys', function () {
    catalogOf(1);
    ($this->apply)();

    expect(queriesDuring($this->apply))->toBe(0);
});

it('reads only the key for a call on a workspace key', function () {
    catalogOf(1);
    WorkspaceAiKeyPolicy::query()->create(['workspace_id' => $this->workspace->id, 'platform_usage' => 'fallback']);
    AiProviderCredential::factory()->forWorkspace($this->workspace)->provider('openrouter')->default()->create();
    ($this->apply)();

    expect(queriesDuring($this->apply))->toBeLessThanOrEqual(1);
});

it('keeps the picker within budget however big the catalog is', function (int $models) {
    catalogOf($models);
    Passport::actingAs($this->owner);
    $url = "/api/v1/model-catalog?workspace_id={$this->workspace->id}";
    $this->getJson($url)->assertOk();

    expect(queriesDuring(fn () => $this->getJson($url)->assertOk()))->toBeLessThanOrEqual(8);
})->with([20, 100, 200]);

it('keeps choosing a source within budget', function () {
    $entry = catalogOf(1);
    Passport::actingAs($this->owner);
    $url = "/api/v1/workspaces/{$this->workspace->id}/model-preferences/{$entry->id}";
    $this->putJson($url, ['source' => 'auto'])->assertOk();

    $route = $entry->routes()->where('execution_provider', 'anthropic')->first();

    expect(queriesDuring(fn () => $this->putJson($url, ['source' => SourceId::forRoute($route->id)])->assertOk()))->toBeLessThanOrEqual(5);
});
