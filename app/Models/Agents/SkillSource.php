<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\SkillSource as BaseSkillSource;
use App\Models\Connectors\ConnectorCredential;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\SkillSourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillSource extends BaseSkillSource
{
    /** @use HasFactory<SkillSourceFactory> */
    use HasFactory;

    /**
     * The app's own SkillSource for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseSkillSource $skillSource): self
    {
        return $skillSource instanceof self ? $skillSource : self::query()->findOrFail($skillSource->getKey());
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

    /**
     * @return BelongsTo<ConnectorCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(ConnectorCredential::class, 'connector_credential_id');
    }
}
