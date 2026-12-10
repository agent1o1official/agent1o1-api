<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\Agent as BaseAgent;
use Agent1o1\Toolbox\Support\ResolvesScopedRouteBindings;
use App\Models\Artifacts\Artifact;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use App\Models\Workflows\Folder;
use App\Models\Workflows\Tag;
use App\Models\Workflows\Workflow;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends BaseAgent
{
    /** @use HasFactory<AgentFactory> */
    use HasFactory, ResolvesScopedRouteBindings;

    /**
     * The app's own Agent for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgent $agent): self
    {
        return $agent instanceof self ? $agent : self::query()->findOrFail($agent->getKey());
    }

    /**
     * `{skill}`, `{workflow}` and `{subagent}` under an agent are *candidates*
     * to attach (`POST {agent}/skills/{skill}`), so they can't resolve through
     * the attached `skills()`/`workflows()`/`subagents()` pivots: they resolve
     * through everything in the agent's own workspace instead.
     *
     * @return array<string, string>
     */
    protected function scopedRouteBindingRelations(): array
    {
        return [
            'deployment' => 'channelDeployments',
            'evaluation' => 'sessionEvaluations',
            'run' => 'reflectionRuns',
            'skill' => 'workspaceSkills',
            'subagent' => 'workspaceAgents',
            'suite' => 'evalSuites',
            'workflow' => 'workspaceWorkflows',
        ];
    }

    /**
     * @return HasMany<Workflow, $this>
     */
    public function workspaceWorkflows(): HasMany
    {
        return $this->hasMany(Workflow::class, 'workspace_id', 'workspace_id');
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Folder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_agent');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Where this agent answers outside the app.
     *
     * @return HasMany<ChannelDeployment, $this>
     */
    public function channelDeployments(): HasMany
    {
        return $this->hasMany(ChannelDeployment::class);
    }

    /**
     * @return HasMany<Artifact, $this>
     */
    public function artifacts(): HasMany
    {
        return $this->hasMany(Artifact::class);
    }

    /**
     * Workflows attached as tools (`Ai/Tools/WorkflowTool`): a real
     * `BelongsToMany` since, unlike built-in nodes, a `Workflow` is a real
     * Eloquent row.
     *
     * @return BelongsToMany<Workflow, $this>
     */
    public function workflows(): BelongsToMany
    {
        return $this->belongsToMany(Workflow::class, 'agent_workflow')
            ->withPivot('approval_policy')
            ->withTimestamps();
    }

    /**
     * @return HasMany<AgentVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(AgentVersion::class);
    }

    /**
     * @return HasMany<AgentSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(AgentSession::class);
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'agent_skill')->withTimestamps();
    }

    /**
     * @return HasMany<AgentAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(AgentAction::class);
    }
}
