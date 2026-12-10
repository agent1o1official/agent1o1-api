<?php

use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelPrice;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Models\Ai\AiCallEvent;
use App\Models\Billing\Plan;
use App\Models\User;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use App\Services\Workspaces\WorkspaceService;

beforeEach(function () {
    config(['billing.model_prices' => []]);

    $this->headers = superAdminHeaders(superAdmin(SuperAdminRole::Viewer));
});

/**
 * A catalog entry on one route, switched on `$daysAgo` days ago (as the audit log records it).
 */
function launchedModel(string $slug, int $daysAgo, string $modelId = 'qwen/qwen3-32b'): ModelCatalog
{
    $model = ModelCatalog::factory()->create(['slug' => $slug, 'is_active' => true]);
    ModelRoute::factory()->forCatalog($model)->create(['execution_provider' => 'openrouter', 'execution_model_id' => $modelId]);

    test()->travelTo(now()->subDays($daysAgo));
    app(SuperAdminAuditLogger::class)->record(null, 'models.updated', $model, ['is_active' => false], ['is_active' => true], 'Launching');
    test()->travelBack();

    return $model;
}

function launches(): array
{
    return collect(test()->withHeaders(test()->headers)->getJson(saUrl('models/discovery/launches'))->assertOk()->json('data'))->keyBy('slug')->all();
}

it('reports a launched model\'s first week of calls, speed, cost and margin', function () {
    $this->freezeTime();
    launchedModel('qwen3-32b', 3);
    ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);
    Plan::factory()->create(['is_active' => true]);
    AiCallEvent::factory()->count(3)->forWorkspace('11111111-1111-4111-8111-111111111111')->costing(0.002)->create(['provider' => 'openrouter', 'model' => 'qwen/qwen3-32b', 'occurred_at' => now()->subDays(2), 'latency_ms' => 800]);
    AiCallEvent::factory()->forWorkspace('22222222-2222-4222-8222-222222222222')->costing(0.002)->create(['provider' => 'openrouter', 'model' => 'qwen/qwen3-32b', 'occurred_at' => now()->subDay(), 'latency_ms' => 1600]);
    AiCallEvent::factory()->failed()->create(['provider' => 'openrouter', 'model' => 'qwen/qwen3-32b', 'occurred_at' => now()->subDay()]);
    AiCallEvent::factory()->create(['provider' => 'openrouter', 'model' => 'qwen/qwen3-32b', 'occurred_at' => now()->subDays(5)]);

    $launch = launches()['qwen3-32b'];

    expect($launch['day'])->toBe(4)
        ->and($launch['complete'])->toBeFalse()
        ->and($launch['calls'])->toBe(5)
        ->and($launch['failed'])->toBe(1)
        ->and($launch['success_rate'])->toEqual(0.8)
        ->and($launch['workspaces'])->toBe(2)
        ->and($launch['latency_ms'])->toBe(['p50' => 800, 'p95' => 1600])
        ->and($launch['cost_usd'])->toEqual(0.008)
        ->and($launch['credits'])->toBeGreaterThan(0)
        ->and($launch['verdict'])->toBe('failing')
        ->and(array_column($launch['daily'], 'calls'))->toBe([0, 3, 2, 0]);
});

it('shows a model nobody has used yet as having no traffic', function () {
    launchedModel('quiet-model', 1);

    expect(launches()['quiet-model']['verdict'])->toBe('no_traffic');
});

it('leaves out models switched on before the window', function () {
    launchedModel('old-model', 45);
    launchedModel('new-model', 2);

    expect(array_keys(launches()))->toBe(['new-model']);
});

it('counts calls on a workspace\'s own key, with no provider cost but their orchestration fee', function () {
    launchedModel('byok-model', 2);
    ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'qwen/qwen3-32b']);
    Plan::factory()->create(['is_active' => true]);
    $credential = AiProviderCredential::factory()->forWorkspace(app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Acme']))->create(['execution_provider' => 'openrouter']);
    AiCallEvent::factory()->count(2)->create(['provider' => 'byok-'.$credential->id, 'model' => 'qwen/qwen3-32b', 'is_byok' => true, 'provider_cost_usd' => 0, 'occurred_at' => now()->subDay()]);
    AiCallEvent::factory()->create(['provider' => 'byok-'.$credential->id, 'model' => 'some-other-model', 'is_byok' => true, 'occurred_at' => now()->subDay()]);

    $launch = launches()['byok-model'];

    expect($launch['calls'])->toBe(2)
        ->and($launch['own_key_calls'])->toBe(2)
        ->and($launch['cost_usd'])->toEqual(0)
        ->and($launch['credits'])->toBeGreaterThan(0);
});
