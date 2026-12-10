<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentEvalSuite as BaseAgentEvalSuite;
use Agent1o1\Toolbox\Support\ResolvesScopedRouteBindings;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentEvalSuiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentEvalSuite extends BaseAgentEvalSuite
{
    /** @use HasFactory<AgentEvalSuiteFactory> */
    use HasFactory, ResolvesScopedRouteBindings;

    /**
     * The app's own AgentEvalSuite for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentEvalSuite $agentEvalSuite): self
    {
        return $agentEvalSuite instanceof self ? $agentEvalSuite : self::query()->findOrFail($agentEvalSuite->getKey());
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
     * @return array<string, string>
     */
    protected function scopedRouteBindingRelations(): array
    {
        return ['evalRun' => 'runs'];
    }
}
