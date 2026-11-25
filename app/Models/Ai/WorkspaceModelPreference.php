<?php

namespace App\Models\Ai;

use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Ai\Access\SeatContextRepository;
use App\Services\Ai\Access\SourcePreference;
use Database\Factories\Ai\WorkspaceModelPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where a workspace has chosen one model to run: see the migration. No row
 * is "Automatic", the operator's route order.
 */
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
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
