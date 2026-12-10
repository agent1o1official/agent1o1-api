<?php

namespace App\Services\SuperAdmin\Alerts\Evaluators;

use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Models\SuperAdmin\AlertRule;
use App\Services\Ai\Operations\ModelHealthReport;
use App\Services\SuperAdmin\Alerts\AlertEvaluator;
use App\Services\SuperAdmin\Alerts\AlertSignal;

/**
 * A built-in default model (the personal assistant's, the workflow
 * builder's) that nothing can run on the platform's keys: switched off, or
 * with no switched-on route the platform has a key for. Members who
 * haven't picked a model of their own, and have no key of their own, see
 * "This model isn't set up yet" until it is fixed, so it stays an open alert
 * until a route has a key.
 */
class InternalModelCannotRun implements AlertEvaluator
{
    public static function type(): string
    {
        return 'internal_model_cannot_run';
    }

    public static function defaults(): array
    {
        return [];
    }

    public function evaluate(AlertRule $rule): array
    {
        $required = ModelHealthReport::requiredInternalSlugs();
        $models = ModelCatalog::query()
            ->with('routes')
            ->where(fn ($query) => $query->whereIn('slug', $required)->orWhere('is_internal', true))
            ->get()
            ->keyBy('slug');

        // A missing entry is the health report's `internal_model_missing`:
        // a setup sync away, not something that breaks while running.
        $signals = [];

        foreach ($models as $model) {
            if (! $model->is_active) {
                if (in_array($model->slug, $required, true)) {
                    $signals[] = new AlertSignal($model->slug, "The built-in model [{$model->slug}] is switched off, so the feature that uses it fails.", ['model' => $model->slug, 'reason' => 'inactive']);
                }

                continue;
            }

            $enabled = $model->routes->where('is_enabled', true);

            if ($enabled->contains(fn (ModelRoute $route): bool => ModelCatalogResolver::providerIsConfigured($route->execution_provider))) {
                continue;
            }

            $providers = $enabled->pluck('execution_provider')->unique()->values()->all();

            $signals[] = new AlertSignal(
                $model->slug,
                $providers === []
                    ? "The built-in model [{$model->slug}] has no switched-on route, so it can't run."
                    : "The built-in model [{$model->slug}] can't run: the platform has no key for ".implode(', ', $providers).'. Switch on a route that has a key, or add one.',
                ['model' => $model->slug, 'reason' => $providers === [] ? 'no_enabled_route' : 'no_key', 'providers' => $providers],
            );
        }

        return $signals;
    }
}
