<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\ReflectionRun as BaseReflectionRun;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\ReflectionRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReflectionRun extends BaseReflectionRun
{
    /** @use HasFactory<ReflectionRunFactory> */
    use HasFactory;

    /**
     * The app's own ReflectionRun for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseReflectionRun $reflectionRun): self
    {
        return $reflectionRun instanceof self ? $reflectionRun : self::query()->findOrFail($reflectionRun->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
