<?php

namespace App\Models\Ai;

use Agent1o1\Inference\Models\ModelCatalog;
use App\Enums\Ai\ProviderModelKind;
use Database\Factories\Ai\ProviderModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One model a provider lists, staged by model discovery (see
 * `ProviderModelSyncer`). Never shown to end users: a row reaches the catalog
 * only through an import, which creates or extends a `ModelCatalog` entry
 * through the catalog's own service. `model_catalog_id` is the entry this
 * model is a route of, kept in step with `model_routes` on every sync.
 */
#[Fillable(['provider', 'model_id', 'canonical_key', 'display_name', 'brand', 'kind', 'context_window', 'max_output_tokens', 'input_modalities', 'output_modalities', 'capabilities', 'pricing', 'is_free', 'enriched_from', 'fingerprint', 'raw', 'model_catalog_id', 'first_seen_at', 'last_seen_at', 'missing_since', 'ignored_at', 'ignored_by'])]
class ProviderModel extends Model
{
    /** @use HasFactory<ProviderModelFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProviderModelKind::class,
            'context_window' => 'integer',
            'max_output_tokens' => 'integer',
            'input_modalities' => 'array',
            'output_modalities' => 'array',
            'capabilities' => 'array',
            'pricing' => 'array',
            'is_free' => 'boolean',
            'enriched_from' => 'array',
            'raw' => 'array',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'missing_since' => 'datetime',
            'ignored_at' => 'datetime',
        ];
    }

    /**
     * The catalog entry this model is a route of, if any.
     *
     * @return BelongsTo<ModelCatalog, $this>
     */
    public function modelCatalog(): BelongsTo
    {
        return $this->belongsTo(ModelCatalog::class);
    }

    /**
     * Not yet in the catalog, not ignored, and still listed: what can be imported.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('model_catalog_id')->whereNull('ignored_at')->whereNull('missing_since');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeLinked(Builder $query): void
    {
        $query->whereNotNull('model_catalog_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeIgnored(Builder $query): void
    {
        $query->whereNotNull('ignored_at');
    }

    /**
     * No longer listed by its provider.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMissing(Builder $query): void
    {
        $query->whereNotNull('missing_since');
    }

    /**
     * First seen within the last `$days` days.
     *
     * @param  Builder<self>  $query
     */
    public function scopeRecentlyAdded(Builder $query, int $days): void
    {
        $query->where('first_seen_at', '>=', now()->subDays($days));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOfKind(Builder $query, ProviderModelKind ...$kinds): void
    {
        $query->whereIn('kind', array_map(fn (ProviderModelKind $kind): string => $kind->value, $kinds));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForProvider(Builder $query, string ...$providers): void
    {
        $query->whereIn('provider', $providers);
    }

    /**
     * Whether the price on the row is what this provider itself lists, rather
     * than one borrowed from another provider for display.
     */
    public function hasReportedPricing(): bool
    {
        return isset($this->pricing['input'], $this->pricing['output']) && ! isset($this->enriched_from['pricing']);
    }

    /**
     * The status the dashboard shows: what an operator would do with the row
     * next. A model its provider stopped listing shows as gone even when the
     * catalog routes to it, since that is the one that needs attention.
     */
    public function status(int $newWindowDays): string
    {
        return match (true) {
            $this->missing_since !== null => 'missing',
            $this->model_catalog_id !== null => 'linked',
            $this->ignored_at !== null => 'ignored',
            $this->first_seen_at->gte(now()->subDays($newWindowDays)) => 'new',
            default => 'available',
        };
    }
}
