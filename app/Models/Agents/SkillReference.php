<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\SkillReference as BaseSkillReference;
use Database\Factories\Agents\SkillReferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SkillReference extends BaseSkillReference
{
    /** @use HasFactory<SkillReferenceFactory> */
    use HasFactory;

    /**
     * The app's own SkillReference for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseSkillReference $skillReference): self
    {
        return $skillReference instanceof self ? $skillReference : self::query()->findOrFail($skillReference->getKey());
    }
}
