<?php

namespace Agent1o1\Inference\Access;

/**
 * Everything global the member-facing model layer reads, built in two
 * queries and cached as one value (see `CatalogIndexRepository`): each
 * entry's identity and routes, which entry a provider chain belongs to, and
 * which entry a `(provider, model id)` pair serves, so usage can be shown
 * under the catalog name instead of the backend id.
 */
final readonly class CatalogIndex
{
    /**
     * @param  array<string, array{id: string, slug: string, display_name: string, brand: string, public: bool}>  $entries
     * @param  array<string, RouteData>  $routes
     * @param  array<string, list<string>>  $routesByEntry  catalog id => route ids, in priority order
     * @param  array<string, string>  $chainOwners  chain hash => catalog id (only chains exactly one entry has)
     * @param  array<string, string>  $servedBy  "provider\nmodel id" => catalog id
     */
    public function __construct(
        public array $entries,
        public array $routes,
        public array $routesByEntry,
        public array $chainOwners,
        public array $servedBy,
    ) {}

    /**
     * @param  array<string, string|null>  $chain
     */
    public static function chainHash(array $chain): string
    {
        return sha1((string) json_encode(array_map(null, array_keys($chain), array_values($chain))));
    }

    /**
     * The catalog entry whose enabled routes make up exactly this chain.
     *
     * @param  array<string, string|null>  $chain
     */
    public function entryForChain(array $chain): ?string
    {
        return $this->chainOwners[self::chainHash($chain)] ?? null;
    }

    /**
     * @return list<RouteData>
     */
    public function enabledRoutes(string $catalogId): array
    {
        return array_values(array_filter(
            array_map(fn (string $id): RouteData => $this->routes[$id], $this->routesByEntry[$catalogId] ?? []),
            fn (RouteData $route): bool => $route->enabled,
        ));
    }

    public function entryIdForSlug(string $slug): ?string
    {
        foreach ($this->entries as $id => $entry) {
            if ($entry['slug'] === $slug) {
                return $id;
            }
        }

        return null;
    }

    public function route(string $routeId): ?RouteData
    {
        return $this->routes[$routeId] ?? null;
    }

    /**
     * The catalog entry a backend `(provider, model id)` serves.
     *
     * @return array{id: string, slug: string, display_name: string, brand: string, public: bool}|null
     */
    public function entryServing(string $provider, string $modelId): ?array
    {
        $id = $this->servedBy["{$provider}\n{$modelId}"] ?? null;

        return $id === null ? null : ($this->entries[$id] ?? null);
    }

    /**
     * What members see a platform route as: its label, or the brand of its entry.
     */
    public function memberLabel(RouteData $route): string
    {
        return self::labelFor($route->memberLabel, $this->entries[$route->catalogId]['brand'] ?? null);
    }

    /**
     * What members call a platform route: the operator's label, else the
     * model's maker ("Anthropic"), never the supplier that serves it.
     */
    public static function labelFor(?string $memberLabel, ?string $brand): string
    {
        if (filled($memberLabel)) {
            return (string) $memberLabel;
        }

        return blank($brand) ? 'Standard' : ucwords(str_replace(['-', '_'], ' ', (string) $brand));
    }
}
