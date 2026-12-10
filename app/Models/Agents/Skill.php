<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\Skill as BaseSkill;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\SkillFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Skill extends BaseSkill
{
    /** @use HasFactory<SkillFactory> */
    use HasFactory;

    /**
     * The app's own Skill for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseSkill $skill): self
    {
        return $skill instanceof self ? $skill : self::query()->findOrFail($skill->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
