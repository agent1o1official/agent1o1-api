<?php

namespace App\Models\Ai;

use App\Models\SuperAdmin\SuperAdmin;
use Database\Factories\Ai\ProviderModelSavedFilterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A named set of model discovery filters, shared by the admin team.
 */
#[Fillable(['name', 'filters', 'super_admin_id'])]
class ProviderModelSavedFilter extends Model
{
    /** @use HasFactory<ProviderModelSavedFilterFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    /**
     * @return BelongsTo<SuperAdmin, $this>
     */
    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class);
    }
}
