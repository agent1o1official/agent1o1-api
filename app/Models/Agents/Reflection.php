<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\Reflection as BaseReflection;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\ReflectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reflection extends BaseReflection
{
    /** @use HasFactory<ReflectionFactory> */
    use HasFactory;

    /**
     * The app's own Reflection for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseReflection $reflection): self
    {
        return $reflection instanceof self ? $reflection : self::query()->findOrFail($reflection->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
