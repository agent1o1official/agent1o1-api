<?php

namespace App\Models\Workflows;

use Agent1o1\Workflows\Models\WorkflowVersion as BaseWorkflowVersion;
use App\Models\User;
use Database\Factories\Workflows\WorkflowVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A published version as the app knows it: who published it.
 *
 * @property-read Workflow $workflow
 */
class WorkflowVersion extends BaseWorkflowVersion
{
    /** @use HasFactory<WorkflowVersionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * The app's own version for one the workflows package hands over, which
     * is always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseWorkflowVersion $version): self
    {
        return $version instanceof self ? $version : self::query()->findOrFail($version->getKey());
    }
}
