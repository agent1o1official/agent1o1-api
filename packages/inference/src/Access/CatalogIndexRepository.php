<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Builds the `CatalogIndex` once and caches it under a version number. Any
 * change to the catalog or its routes bumps the version (`bump()`), so a
 * stale index is never read, and nothing has to delete many keys. Within a
 * request or queue job the index is also kept in memory (this class is a
 * scoped singleton). If the cache store fails, the index is built from the
 * database, as before: a cache outage never stops a model call.
 */
class CatalogIndexRepository
{
    private const string VERSION_KEY = 'inference:catalog:version';

    private const int TTL_SECONDS = 3600;

    private ?CatalogIndex $memo = null;

    public function get(): CatalogIndex
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        try {
            $version = (int) Cache::get(self::VERSION_KEY, 0);

            return $this->memo = Cache::remember("inference:catalog:{$version}", self::TTL_SECONDS, fn (): CatalogIndex => $this->build());
        } catch (Throwable $e) {
            report($e);

            return $this->memo = $this->build();
        }
    }

    /**
     * Makes every cached index stale.
     */
    public function bump(): void
    {
        $this->memo = null;

        try {
            Cache::increment(self::VERSION_KEY) ?: Cache::forever(self::VERSION_KEY, 1);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function build(): CatalogIndex
    {
        $catalog = ModelCatalog::query()->get(['id', 'slug', 'display_name', 'brand', 'is_active', 'is_internal']);
        $routes = ModelRoute::query()
            ->orderBy('priority')
            ->get(['id', 'model_catalog_id', 'execution_provider', 'execution_model_id', 'priority', 'is_enabled', 'member_label', 'member_selectable']);

        $entries = [];
        $active = [];

        foreach ($catalog as $entry) {
            $entries[$entry->id] = ['id' => $entry->id, 'slug' => $entry->slug, 'display_name' => $entry->display_name, 'brand' => (string) $entry->brand, 'public' => $entry->is_active && ! $entry->is_internal];
            $active[$entry->id] = $entry->is_active;
        }

        $routeData = [];
        $routesByEntry = [];
        $servedBy = [];
        $chains = [];

        foreach ($routes as $route) {
            $data = new RouteData(
                id: $route->id,
                catalogId: $route->model_catalog_id,
                provider: $route->execution_provider,
                modelId: $route->execution_model_id,
                priority: (int) $route->priority,
                enabled: (bool) $route->is_enabled,
                memberLabel: $route->member_label,
                memberSelectable: (bool) ($route->member_selectable ?? true),
            );

            $routeData[$data->id] = $data;
            $routesByEntry[$data->catalogId][] = $data->id;
            $servedBy["{$data->provider}\n{$data->modelId}"] ??= $data->catalogId;

            // Built exactly like `ModelCatalogResolver::resolve()` builds a chain.
            if ($data->enabled && ($active[$data->catalogId] ?? false)) {
                $chains[$data->catalogId][$data->provider] = $data->modelId;
            }
        }

        $owners = [];
        $taken = [];

        foreach ($chains as $catalogId => $chain) {
            $hash = CatalogIndex::chainHash($chain);
            $taken[$hash] = ($taken[$hash] ?? 0) + 1;
            $owners[$hash] = $catalogId;
        }

        // A chain two entries share can't tell which entry a call is for.
        $owners = array_filter($owners, fn (string $hash): bool => $taken[$hash] === 1, ARRAY_FILTER_USE_KEY);

        return new CatalogIndex($entries, $routeData, $routesByEntry, $owners, $servedBy);
    }
}
