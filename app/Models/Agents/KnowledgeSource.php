<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\KnowledgeSource as BaseKnowledgeSource;
use App\Models\Connectors\ConnectorCredential;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeSource extends BaseKnowledgeSource
{
    /**
     * The app's own KnowledgeSource for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseKnowledgeSource $knowledgeSource): self
    {
        return $knowledgeSource instanceof self ? $knowledgeSource : self::query()->findOrFail($knowledgeSource->getKey());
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
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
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
