<?php

use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryCompareController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryGoLiveController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryImportController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryLaunchController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryModelController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryPriceChangeController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryProviderController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoveryRuleController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery\DiscoverySyncController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminEndpointController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminModelController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminModelInsightController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminModelLifecycleController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminModelPriceController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminModelRouteController;
use App\Http\Controllers\Api\SuperAdmin\V1\Models\SuperAdminProviderController;
use Illuminate\Support\Facades\Route;

/*
| Managing the AI models: the catalog and its routes, what each backend model
| costs, the operator's own endpoints, retirement, and the read-only views
| (health, providers, workspaces' own keys, usage, margins).
|
| Reading needs `models.view` (every role); changing the catalog, routes and
| endpoints needs `models.manage`; prices need `models.prices`. Changes to an
| internal model, and anything that stores a secret, also need a fresh
| authenticator code (see the form requests).
|
| `discovery/*` is model discovery: every provider's model list staged for
| browsing, and imported into the catalog on request. It is registered
| before the `{model}` routes.
*/
$base = [
    'throttle:super-admin', 'auth:super-admin', 'super-admin.ip:account', 'super-admin.active',
    'super-admin.two-factor', 'super-admin.audit',
];

Route::prefix('models')->as('models.')->group(function () use ($base) {
    Route::middleware([...$base, 'super-admin.can:models.view'])->group(function () {
        Route::prefix('discovery')->as('discovery.')->group(function () {
            Route::get('providers', [DiscoveryProviderController::class, 'index'])->name('providers');
            Route::get('models', [DiscoveryModelController::class, 'index'])->name('index');
            Route::get('models/{providerModel}', [DiscoveryModelController::class, 'show'])->whereUuid('providerModel')->name('show');
            Route::get('facets', [DiscoveryModelController::class, 'facets'])->name('facets');
            Route::get('syncs', [DiscoverySyncController::class, 'index'])->name('syncs');
            Route::get('imports', [DiscoveryImportController::class, 'index'])->name('imports.index');
            Route::get('imports/{import}', [DiscoveryImportController::class, 'show'])->whereUuid('import')->name('imports.show');
            Route::get('price-changes', [DiscoveryPriceChangeController::class, 'index'])->name('price-changes.index');
            Route::get('compare', [DiscoveryCompareController::class, 'show'])->name('compare');
            Route::get('models/{providerModel}/replacements', [DiscoveryGoLiveController::class, 'replacements'])->whereUuid('providerModel')->name('replacements');
            Route::get('launches', [DiscoveryLaunchController::class, 'index'])->name('launches');
            Route::get('rules', [DiscoveryRuleController::class, 'index'])->name('rules.index');
            Route::get('saved-filters', [DiscoveryRuleController::class, 'filters'])->name('saved-filters.index');
            Route::post('saved-filters', [DiscoveryRuleController::class, 'saveFilter'])->middleware('throttle:super-admin-sensitive')->name('saved-filters.store');
            Route::delete('saved-filters/{filter}', [DiscoveryRuleController::class, 'deleteFilter'])->middleware('throttle:super-admin-sensitive')->whereUuid('filter')->name('saved-filters.destroy');
        });

        Route::get('/', [SuperAdminModelController::class, 'index'])->name('index');
        Route::get('health', [SuperAdminModelInsightController::class, 'health'])->name('health');
        Route::get('providers', [SuperAdminModelInsightController::class, 'providers'])->name('providers');
        Route::get('providers/{provider}/impact', [SuperAdminProviderController::class, 'impact'])->where('provider', '[A-Za-z0-9._-]+')->name('providers.impact');
        Route::get('byok', [SuperAdminModelInsightController::class, 'byok'])->name('byok');
        Route::get('usage', [SuperAdminModelInsightController::class, 'usage'])->name('usage');
        Route::get('usage/workspaces', [SuperAdminModelInsightController::class, 'topSpenders'])->name('usage.workspaces');
        Route::get('usage/daily', [SuperAdminModelInsightController::class, 'dailyUsage'])->name('usage.daily');
        Route::get('margins', [SuperAdminModelInsightController::class, 'margins'])->name('margins');
        Route::get('prices', [SuperAdminModelPriceController::class, 'index'])->name('prices.index');
        Route::get('prices/readiness', [SuperAdminModelPriceController::class, 'readiness'])->name('prices.readiness');
        Route::get('prices/{price}/versions', [SuperAdminModelPriceController::class, 'versions'])->whereUuid('price')->name('prices.versions');
        Route::get('{model}', [SuperAdminModelController::class, 'show'])->whereUuid('model')->name('show');
        Route::get('{model}/retirement-impact', [SuperAdminModelLifecycleController::class, 'impact'])->whereUuid('model')->name('impact');
    });

    Route::middleware([...$base, 'super-admin.can:models.manage'])->group(function () {
        Route::prefix('discovery')->as('discovery.')->middleware('throttle:super-admin-sensitive')->group(function () {
            Route::post('sync', [DiscoverySyncController::class, 'syncAll'])->name('sync');
            Route::post('providers/{provider}/sync', [DiscoverySyncController::class, 'syncProvider'])->where('provider', '[A-Za-z0-9._-]+')->name('providers.sync');
            Route::post('import/preview', [DiscoveryImportController::class, 'preview'])->name('import.preview');
            Route::post('import', [DiscoveryImportController::class, 'store'])->name('import');
            Route::post('ignore', [DiscoveryModelController::class, 'ignore'])->name('ignore');
            Route::post('unignore', [DiscoveryModelController::class, 'unignore'])->name('unignore');
            Route::post('go-live', [DiscoveryGoLiveController::class, 'goLive'])->name('go-live');
            Route::post('models/{providerModel}/replace', [DiscoveryGoLiveController::class, 'replace'])->whereUuid('providerModel')->name('replace');
            Route::post('compare/make-first', [DiscoveryCompareController::class, 'makeFirst'])->name('compare.make-first');
            Route::post('price-changes/acknowledge', [DiscoveryPriceChangeController::class, 'acknowledge'])->name('price-changes.acknowledge');
            Route::post('rules', [DiscoveryRuleController::class, 'store'])->name('rules.store');
            Route::patch('rules/{rule}', [DiscoveryRuleController::class, 'update'])->whereUuid('rule')->name('rules.update');
            Route::delete('rules/{rule}', [DiscoveryRuleController::class, 'destroy'])->whereUuid('rule')->name('rules.destroy');
            Route::post('rules/{rule}/run', [DiscoveryRuleController::class, 'run'])->whereUuid('rule')->name('rules.run');
        });

        Route::get('endpoints', [SuperAdminEndpointController::class, 'index'])->name('endpoints.index');
        Route::post('endpoints', [SuperAdminEndpointController::class, 'store'])->middleware('throttle:super-admin-sensitive')->name('endpoints.store');
        Route::patch('endpoints/{endpoint}', [SuperAdminEndpointController::class, 'update'])->middleware('throttle:super-admin-sensitive')->whereUuid('endpoint')->name('endpoints.update');
        Route::delete('endpoints/{endpoint}', [SuperAdminEndpointController::class, 'destroy'])->middleware('throttle:super-admin-sensitive')->whereUuid('endpoint')->name('endpoints.destroy');
        Route::post('endpoints/{endpoint}/test', [SuperAdminEndpointController::class, 'test'])->middleware('throttle:super-admin-sensitive')->whereUuid('endpoint')->name('endpoints.test');

        Route::post('providers/{provider}/pause', [SuperAdminProviderController::class, 'pause'])->middleware('throttle:super-admin-sensitive')->where('provider', '[A-Za-z0-9._-]+')->name('providers.pause');
        Route::post('providers/{provider}/resume', [SuperAdminProviderController::class, 'resume'])->middleware('throttle:super-admin-sensitive')->where('provider', '[A-Za-z0-9._-]+')->name('providers.resume');
        Route::patch('providers/{provider}', [SuperAdminProviderController::class, 'update'])->middleware('throttle:super-admin-sensitive')->where('provider', '[A-Za-z0-9._-]+')->name('providers.update');
        Route::put('providers/{provider}/connect-credentials', [SuperAdminProviderController::class, 'setConnectCredentials'])->middleware('throttle:super-admin-sensitive')->where('provider', '[A-Za-z0-9._-]+')->name('providers.connect-credentials.update');
        Route::delete('providers/{provider}/connect-credentials', [SuperAdminProviderController::class, 'clearConnectCredentials'])->middleware('throttle:super-admin-sensitive')->where('provider', '[A-Za-z0-9._-]+')->name('providers.connect-credentials.destroy');

        Route::post('/', [SuperAdminModelController::class, 'store'])->name('store');
        Route::patch('{model}', [SuperAdminModelController::class, 'update'])->whereUuid('model')->name('update');

        Route::post('{model}/routes', [SuperAdminModelRouteController::class, 'store'])->whereUuid('model')->name('routes.store');
        Route::post('{model}/routes/reorder', [SuperAdminModelRouteController::class, 'reorder'])->whereUuid('model')->name('routes.reorder');
        Route::patch('{model}/routes/{route}', [SuperAdminModelRouteController::class, 'update'])->whereUuid(['model', 'route'])->name('routes.update');
        Route::delete('{model}/routes/{route}', [SuperAdminModelRouteController::class, 'destroy'])->whereUuid(['model', 'route'])->name('routes.destroy');
        Route::post('{model}/routes/{route}/test', [SuperAdminModelRouteController::class, 'test'])
            ->middleware('throttle:super-admin-sensitive')
            ->whereUuid(['model', 'route'])
            ->name('routes.test');

        Route::post('{model}/deprecate', [SuperAdminModelLifecycleController::class, 'deprecate'])->whereUuid('model')->name('deprecate');
        Route::post('{model}/retire', [SuperAdminModelLifecycleController::class, 'retire'])->whereUuid('model')->name('retire');
        Route::post('{model}/restore', [SuperAdminModelLifecycleController::class, 'restore'])->whereUuid('model')->name('restore');
    });

    Route::middleware([...$base, 'super-admin.can:models.prices'])->group(function () {
        Route::put('prices', [SuperAdminModelPriceController::class, 'upsert'])->name('prices.upsert');
        Route::post('prices/{price}/verify', [SuperAdminModelPriceController::class, 'verify'])->whereUuid('price')->name('prices.verify');
        Route::delete('prices/{price}', [SuperAdminModelPriceController::class, 'destroy'])->whereUuid('price')->name('prices.destroy');
    });
});
