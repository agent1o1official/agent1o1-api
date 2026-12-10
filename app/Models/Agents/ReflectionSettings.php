<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\ReflectionSettings as BaseReflectionSettings;
use Database\Factories\Agents\ReflectionSettingsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ReflectionSettings extends BaseReflectionSettings
{
    /** @use HasFactory<ReflectionSettingsFactory> */
    use HasFactory;

    /**
     * The app's own ReflectionSettings for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseReflectionSettings $reflectionSettings): self
    {
        return $reflectionSettings instanceof self ? $reflectionSettings : self::query()->findOrFail($reflectionSettings->getKey());
    }
}
