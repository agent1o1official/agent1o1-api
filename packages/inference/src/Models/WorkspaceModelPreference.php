<?php

namespace Agent1o1\Inference\Models;

use Agent1o1\Inference\Access\SeatContextRepository;
use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\Database\Factories\WorkspaceModelPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where a workspace has chosen one model to run: see the migration. No row
 * is "Automatic", the operator's route order.
 */
#[UseFactory(WorkspaceModelPreferenceFactory::class)]
#[Fillable(['workspace_id', 'model_catalog_id', 'model_route_id', 'own_key_provider', 'strict', 'set_by'])]
class WorkspaceModelPreference extends Model
{
    /** @use HasFactory<WorkspaceModelPreferenceFactory> */
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        // Members' seats cache the workspace's choices: see `SeatContextRepository`.
        static::saved(fn (self $model) => app(SeatContextRepository::class)->bump($model->workspace_id));
        static::deleted(fn (self $model) => app(SeatContextRepository::class)->bump($model->workspace_id));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['strict' => 'boolean'];
    }

    public function toPreference(): ?SourcePreference
    {
        return SourcePreference::fromArray(['route_id' => $this->model_route_id, 'own_key_provider' => $this->own_key_provider, 'strict' => $this->strict]);
    }

    /**
     * @return BelongsTo<ModelCatalog, $this>
     */
    public function modelCatalog(): BelongsTo
    {
        return $this->belongsTo(ModelCatalog::class);
    }

    /**
     * @return BelongsTo<ModelRoute, $this>
     */
    public function modelRoute(): BelongsTo
    {
        return $this->belongsTo(ModelRoute::class);
    }
}
