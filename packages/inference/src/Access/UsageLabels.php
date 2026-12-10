<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Models\AiProviderCredential;

/**
 * How recorded model calls are shown to members: under the catalog name of
 * the model and the source it ran on ("Anthropic", "Your OpenAI key"),
 * never the supplier or backend model id the platform used. Reads the
 * cached catalog index; a workspace key's provider costs one query for all
 * rows together.
 */
final class UsageLabels
{
    public function __construct(private readonly CatalogIndexRepository $catalog) {}

    /**
     * Rows of `{provider, model, is_byok, ...counts}` regrouped by model name
     * and source, counts summed.
     *
     * @param  iterable<object{provider: string, model: string, is_byok: mixed}>  $rows
     * @param  list<string>  $counts  the numeric columns to carry and sum
     * @return list<array<string, mixed>> each `{model, source, own_key, ...counts}`
     */
    public function group(iterable $rows, array $counts): array
    {
        $rows = is_array($rows) ? $rows : iterator_to_array($rows);
        $keyProviders = $this->keyProviders($rows);
        $index = $this->catalog->get();
        /** @var array<string, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $ownKey = (bool) $row->is_byok || ByokProviderRegistrar::isByok($row->provider);
            $provider = $ownKey ? ($keyProviders[$row->provider] ?? null) : $row->provider;
            $entry = $this->entryFor($index, $provider, (string) $row->model);

            $source = match (true) {
                $ownKey && $provider !== null => 'Your '.config("byok.providers.{$provider}.label", $provider).' key',
                $ownKey => 'Your key',
                default => $this->platformLabel($index, $entry, (string) $provider, (string) $row->model),
            };
            $name = $entry['display_name'] ?? 'Other model';
            $key = "{$name}\n{$source}";

            $grouped[$key] ??= ['model' => $name, 'source' => $source, 'own_key' => $ownKey, ...array_fill_keys($counts, 0)];

            foreach ($counts as $count) {
                $grouped[$key][$count] += (int) ($row->{$count} ?? 0);
            }
        }

        return array_values($grouped);
    }

    /**
     * @param  array{id: string, slug: string, display_name: string, brand: string, public: bool}|null  $entry
     */
    private function platformLabel(CatalogIndex $index, ?array $entry, string $provider, string $model): string
    {
        foreach ($entry === null ? [] : $index->enabledRoutes($entry['id']) as $route) {
            if ($route->provider === $provider && $route->modelId === $model) {
                return $index->memberLabel($route);
            }
        }

        return CatalogIndex::labelFor(null, $entry['brand'] ?? null);
    }

    /**
     * @return array{id: string, slug: string, display_name: string, brand: string, public: bool}|null
     */
    private function entryFor(CatalogIndex $index, ?string $provider, string $model): ?array
    {
        if ($provider !== null && ($entry = $index->entryServing($provider, $model)) !== null) {
            return $entry;
        }

        foreach ($index->routes as $route) {
            if ($route->modelId === $model) {
                return $index->entries[$route->catalogId] ?? null;
            }
        }

        return null;
    }

    /**
     * @param  array<int, object{provider: string}>  $rows
     * @return array<string, string> `byok-{id}` => provider
     */
    private function keyProviders(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            if (ByokProviderRegistrar::isByok($row->provider)) {
                $ids[$row->provider] = substr($row->provider, strlen(ByokProviderRegistrar::PREFIX));
            }
        }

        if ($ids === []) {
            return [];
        }

        $providers = AiProviderCredential::withTrashed()->whereKey(array_values($ids))->pluck('execution_provider', 'id');

        return array_filter(array_map(fn (string $id): ?string => $providers[$id] ?? null, $ids));
    }
}
