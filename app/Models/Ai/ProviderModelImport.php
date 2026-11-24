<?php

namespace App\Models\Ai;

use App\Enums\Ai\ProviderModelImportStatus;
use App\Models\SuperAdmin\SuperAdmin;
use Database\Factories\Ai\ProviderModelImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One import of discovered models into the catalog, and its progress. See
 * `ProviderModelImporter`.
 */
#[Fillable(['super_admin_id', 'status', 'options', 'selection', 'reason', 'total', 'processed', 'created', 'attached', 'skipped', 'failed', 'results', 'started_at', 'finished_at'])]
class ProviderModelImport extends Model
{
    /** @use HasFactory<ProviderModelImportFactory> */
    use HasFactory, HasUuids;

    /**
     * The most per-model outcomes kept on the row.
     */
    public const int MAX_RESULTS = 1000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProviderModelImportStatus::class,
            'options' => 'array',
            'selection' => 'array',
            'total' => 'integer',
            'processed' => 'integer',
            'created' => 'integer',
            'attached' => 'integer',
            'skipped' => 'integer',
            'failed' => 'integer',
            'results' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class);
    }
}
