<?php

namespace App\Models\Ai;

use App\Enums\Ai\ProviderModelSyncStatus;
use App\Models\SuperAdmin\SuperAdmin;
use Database\Factories\Ai\ProviderModelSyncFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One attempt to read a provider's model list, with what it found. A failed
 * attempt keeps a trimmed error that never contains a key.
 */
#[Fillable(['provider', 'status', 'trigger', 'super_admin_id', 'found_count', 'new_count', 'changed_count', 'missing_count', 'price_changed_count', 'error', 'started_at', 'finished_at'])]
class ProviderModelSync extends Model
{
    /** @use HasFactory<ProviderModelSyncFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProviderModelSyncStatus::class,
            'found_count' => 'integer',
            'new_count' => 'integer',
            'changed_count' => 'integer',
            'missing_count' => 'integer',
            'price_changed_count' => 'integer',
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
