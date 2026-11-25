<?php

namespace App\Services\SuperAdmin\Models\Discovery;

use App\Models\Ai\ProviderModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns the discovery screen's filters into a `ProviderModel` query. The list
 * endpoint and "import all matching" both go through here, so what an
 * operator sees is exactly what gets imported.
 *
 * @phpstan-type Filters array{provider?: list<string>, brand?: list<string>, kind?: list<string>, status?: string, q?: string, tool_use?: bool|null, vision?: bool|null, reasoning?: bool|null, free?: bool|null, min_context?: int, max_input_price?: float, max_output_price?: float, canonical_key?: string, sort?: string, direction?: string}
 */
class ProviderModelFilter
{
    public const array STATUSES = ['available', 'new', 'linked', 'ignored', 'missing', 'all'];

    public const array SORTS = ['name', 'newest', 'context', 'input_price', 'output_price', 'provider'];

    /**
     * The filters every query starts from when a request leaves them out.
     *
     * @var array{status: string, kind: list<string>}
     */
    public const array DEFAULTS = ['status' => 'available', 'kind' => ['chat']];

    /**
     * @param  Filters  $filters
     * @param  list<string>  $except  filter names to leave out (a facet counts across its own dimension)
     * @return Builder<ProviderModel>
     */
    public function query(array $filters, array $except = []): Builder
    {
        $filters = $this->withDefaults($filters);
        $has = fn (string $name): bool => ! in_array($name, $except, true) && isset($filters[$name]) && $filters[$name] !== [] && $filters[$name] !== '';
        $query = ProviderModel::query();

        if ($has('provider')) {
            $query->whereIn('provider', (array) $filters['provider']);
        }

        if ($has('brand')) {
            $query->whereIn('brand', array_map('strtolower', (array) $filters['brand']));
        }

        if ($has('kind') && ! in_array('all', (array) $filters['kind'], true)) {
            $query->whereIn('kind', (array) $filters['kind']);
        }

        if ($has('status')) {
            $this->applyStatus($query, (string) $filters['status']);
        }

        if ($has('q')) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']).'%';
            $query->where(fn (Builder $inner) => $inner->whereLike('model_id', $term)->orWhereLike('display_name', $term)->orWhereLike('brand', $term));
        }

        foreach (['tool_use', 'vision', 'reasoning'] as $capability) {
            if (! in_array($capability, $except, true) && array_key_exists($capability, $filters) && $filters[$capability] !== null) {
                $filters[$capability]
                    ? $query->where("capabilities->{$capability}", true)
                    : $query->where(fn (Builder $inner) => $inner->whereNull("capabilities->{$capability}")->orWhere("capabilities->{$capability}", false));
            }
        }

        if (! in_array('free', $except, true) && array_key_exists('free', $filters) && $filters['free'] !== null) {
            $query->where('is_free', (bool) $filters['free']);
        }

        if ($has('min_context')) {
            $query->where('context_window', '>=', (int) $filters['min_context']);
        }

        if ($has('max_input_price')) {
            $query->whereRaw($this->number('pricing->input').' <= ?', [(float) $filters['max_input_price']]);
        }

        if ($has('max_output_price')) {
            $query->whereRaw($this->number('pricing->output').' <= ?', [(float) $filters['max_output_price']]);
        }

        if ($has('canonical_key')) {
            $query->where('canonical_key', (string) $filters['canonical_key']);
        }

        return $query;
    }

    /**
     * @param  Builder<ProviderModel>  $query
     * @param  Filters  $filters
     * @return Builder<ProviderModel>
     */
    public function sort(Builder $query, array $filters): Builder
    {
        $direction = ($filters['direction'] ?? null) === 'desc' ? 'desc' : 'asc';

        match ($filters['sort'] ?? 'name') {
            'newest' => $query->orderBy('first_seen_at', ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
            'context' => $query->orderByRaw('context_window is null')->orderBy('context_window', $direction),
            'input_price' => $query->orderByRaw($this->number('pricing->input').' is null')->orderByRaw($this->number('pricing->input').' '.$direction),
            'output_price' => $query->orderByRaw($this->number('pricing->output').' is null')->orderByRaw($this->number('pricing->output').' '.$direction),
            'provider' => $query->orderBy('provider', $direction),
            default => $query->orderByRaw('coalesce(display_name, model_id) '.$direction),
        };

        return $query->orderBy('provider')->orderBy('model_id');
    }

    /**
     * Counts per provider, brand, kind and status for the filter sidebar.
     * Each dimension is counted with every other active filter applied but
     * its own left out, so picking one provider still shows the others.
     *
     * @param  Filters  $filters
     * @return array{provider: array<string, int>, brand: array<string, int>, kind: array<string, int>, status: array<string, int>}
     */
    public function facets(array $filters): array
    {
        $count = fn (string $column): array => $this->query($filters, [$column])
            ->toBase()
            ->selectRaw("{$column} as facet, count(*) as aggregate")
            ->groupBy($column)
            ->orderBy($column)
            ->get()
            ->filter(fn ($row): bool => $row->facet !== null)
            ->mapWithKeys(fn ($row): array => [(string) $row->facet => (int) $row->aggregate])
            ->all();

        $status = [];

        foreach (self::STATUSES as $name) {
            $status[$name] = $this->query([...$filters, 'status' => $name])->count();
        }

        return [
            'provider' => $count('provider'),
            'brand' => $count('brand'),
            'kind' => $count('kind'),
            'status' => $status,
        ];
    }

    /**
     * @param  Filters  $filters
     * @return Filters
     */
    public function withDefaults(array $filters): array
    {
        $filters['status'] = isset($filters['status']) && in_array($filters['status'], self::STATUSES, true) ? $filters['status'] : self::DEFAULTS['status'];
        $filters['kind'] = isset($filters['kind']) && $filters['kind'] !== [] ? $filters['kind'] : self::DEFAULTS['kind'];

        return $filters;
    }

    /**
     * @param  Builder<ProviderModel>  $query
     */
    private function applyStatus(Builder $query, string $status): void
    {
        match ($status) {
            'available' => $query->available(),
            'new' => $query->available()->recentlyAdded((int) config('model_discovery.new_window_days', 7)),
            'linked' => $query->linked(),
            'ignored' => $query->ignored(),
            'missing' => $query->missing(),
            default => null,
        };
    }

    /**
     * A JSON value as a number, so prices compare and sort numerically on
     * every database (PostgreSQL reads a JSON path as text).
     */
    private function number(string $path): string
    {
        $model = new ProviderModel;
        $column = $model->newQuery()->getQuery()->getGrammar()->wrap($path);

        return match ($model->getConnection()->getDriverName()) {
            'pgsql' => "cast({$column} as double precision)",
            'mysql', 'mariadb' => "cast({$column} as decimal(20, 6))",
            default => "cast({$column} as real)",
        };
    }
}
