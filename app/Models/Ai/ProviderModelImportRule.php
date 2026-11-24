<?php

namespace App\Models\Ai;

use App\Models\SuperAdmin\SuperAdmin;
use Database\Factories\Ai\ProviderModelImportRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Import every new model that matches this filter, with these options." See
 * `ProviderModelRuleRunner`.
 */
#[Fillable(['name', 'filter', 'options', 'is_enabled', 'super_admin_id', 'last_run_at', 'last_imported', 'last_import_id'])]
class ProviderModelImportRule extends Model
{
    /** @use HasFactory<ProviderModelImportRuleFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filter' => 'array',
            'options' => 'array',
            'is_enabled' => 'boolean',
            'last_run_at' => 'datetime',
            'last_imported' => 'integer',
        ];
    }

    /**
     * Who made the rule: imports run as them.
     *
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class);
    }
}
