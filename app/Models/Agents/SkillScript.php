<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\SkillScript as BaseSkillScript;
use Database\Factories\Agents\SkillScriptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SkillScript extends BaseSkillScript
{
    /** @use HasFactory<SkillScriptFactory> */
    use HasFactory;

    /**
     * The app's own SkillScript for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseSkillScript $skillScript): self
    {
        return $skillScript instanceof self ? $skillScript : self::query()->findOrFail($skillScript->getKey());
    }
}
