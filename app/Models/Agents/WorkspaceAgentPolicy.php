<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\WorkspaceAgentPolicy as BaseWorkspaceAgentPolicy;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceAgentPolicy extends BaseWorkspaceAgentPolicy
{
    /**
     * The app's own WorkspaceAgentPolicy for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseWorkspaceAgentPolicy $workspaceAgentPolicy): self
    {
        return $workspaceAgentPolicy instanceof self ? $workspaceAgentPolicy : self::query()->findOrFail($workspaceAgentPolicy->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
