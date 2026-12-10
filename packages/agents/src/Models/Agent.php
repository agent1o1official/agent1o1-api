<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A conversational, tool-driven assistant: the "Agent" layer distinct from
 * the Workflow engine (docs/PLAN.md's "Architecture Overview"). Named `Agent`
 * (not `AgentModel`) per project convention; registered in
 * `AppServiceProvider::configureMorphMap()` as `TriggerTargetType::Agent`.
 */
#[Fillable(['workspace_id', 'folder_id', 'name', 'slug', 'description', 'icon', 'color', 'instructions', 'provider', 'model', 'model_catalog_id', 'model_source', 'temperature', 'settings', 'allow_self_updates', 'allow_skill_editing', 'allow_self_clone', 'autonomy_mode', 'test_mode', 'allow_web_fetch', 'created_by'])]
class Agent extends Model
{
    use BecomesAppModel, HasUuids, SoftDeletes;

    public const ICONS = [
        'bot', 'brain', 'sparkles', 'search', 'target', 'shield', 'rocket', 'layers', 'flame', 'sliders-horizontal',
        'users', 'database', 'calendar-days', 'file-text', 'mail', 'megaphone', 'chart-line', 'headphones', 'code',
    ];

    public const COLORS = ['purple', 'green', 'blue', 'teal', 'orange', 'red', 'rainbow'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'provider' => 'anthropic',
        'allow_self_updates' => false,
        'allow_skill_editing' => false,
        'allow_self_clone' => true,
        'autonomy_mode' => 'ask',
        'test_mode' => false,
        'allow_web_fetch' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'settings' => 'array',
            'model_source' => 'array',
            'allow_self_updates' => 'boolean',
            'allow_skill_editing' => 'boolean',
            'allow_self_clone' => 'boolean',
            'autonomy_mode' => AutonomyMode::class,
            'test_mode' => 'boolean',
            'allow_web_fetch' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function workspaceSkills(): HasMany
    {
        return $this->hasMany(AppModels::model(Skill::class), 'workspace_id', 'workspace_id');
    }

    /**
     * @return HasMany<Agent, $this>
     */
    public function workspaceAgents(): HasMany
    {
        return $this->hasMany(AppModels::model(self::class), 'workspace_id', 'workspace_id');
    }

    /**
     * The public model identity this agent runs against, when opted in:
     * see `ModelCatalogResolver`. `null` means this agent still
     * runs on its plain `provider`/`model` columns directly.
     *
     * @return BelongsTo<ModelCatalog, $this>
     */
    public function modelCatalog(): BelongsTo
    {
        return $this->belongsTo(ModelCatalog::class);
    }

    /**
     * @return HasMany<covariant AgentVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentVersion::class));
    }

    /**
     * @return HasMany<covariant AgentSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentSession::class));
    }

    /**
     * Built-in/custom nodes attached as tools: see `AgentToolBinding`'s
     * docblock for the security-boundary design. Not a `BelongsToMany`
     * (unlike `workflows()` below) since built-in nodes have no row of
     * their own to belong to.
     *
     * @return HasMany<AgentToolBinding, $this>
     */
    public function toolBindings(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentToolBinding::class));
    }

    /**
     * Other agents this one may hand work to through `InvokeAgentTool`.
     *
     * @return BelongsToMany<self, $this>
     */
    public function subagents(): BelongsToMany
    {
        return $this->belongsToMany(AppModels::model(self::class), 'agent_subagents', 'agent_id', 'subagent_id')->withTimestamps();
    }

    /**
     * Reusable instruction snippets injected into the system prompt
     * alongside `instructions()`: see `Services\Agents\SkillInjector`.
     *
     * @return BelongsToMany<covariant Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(AppModels::model(Skill::class), 'agent_skill')->withTimestamps();
    }

    /**
     * `document_embeddings.collection`s explicitly attached to this agent,
     * each searched on demand or put in its prompt on every turn (`mode`):
     * the opt-in scoping `ToolRegistry` prefers over its workspace-wide
     * fallback, and what `SkillInjector` reads always-included knowledge from.
     *
     * @return HasMany<AgentKnowledgeCollection, $this>
     */
    public function knowledgeCollections(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentKnowledgeCollection::class));
    }

    /**
     * The `document_embeddings.collection` this agent's own exported
     * artifacts are indexed under: see `StoreArtifactAction`. Always
     * implicitly searchable by this agent, unlike `knowledgeCollections()`
     * which must be attached explicitly.
     */
    public function artifactKnowledgeCollection(): string
    {
        return "artifacts:{$this->id}";
    }

    /**
     * Durable key/value facts read/written across sessions.
     *
     * @return HasMany<AgentMemory, $this>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentMemory::class));
    }

    /**
     * The memories a conversation with `$userId` may see: that user's own
     * plus workspace-wide ones (user_id null): a memory tied to one user
     * must never reach another user's conversation.
     *
     * @return HasMany<AgentMemory, $this>
     */
    public function memoriesVisibleTo(?string $userId): HasMany
    {
        return $this->memories()->where(fn ($query) => $query->whereNull('user_id')->when($userId, fn ($query) => $query->orWhere('user_id', $userId)));
    }

    /**
     * Saved test suites graded against this agent: see `EvalRunner`.
     *
     * @return HasMany<AgentEvalSuite, $this>
     */
    public function evalSuites(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentEvalSuite::class));
    }

    /**
     * Whether/how this agent periodically reviews its own past sessions:
     * see `Services\Agents\ReflectionAnalyzer`.
     *
     * @return HasOne<ReflectionSettings, $this>
     */
    public function reflectionSettings(): HasOne
    {
        return $this->hasOne(AppModels::model(ReflectionSettings::class));
    }

    /**
     * @return HasMany<ReflectionRun, $this>
     */
    public function reflectionRuns(): HasMany
    {
        return $this->hasMany(AppModels::model(ReflectionRun::class));
    }

    /**
     * Whether/how this agent's live sessions are automatically graded after
     * each turn: see `Services\Agents\SessionEvaluator`.
     *
     * @return HasOne<AgentEvaluationSettings, $this>
     */
    public function evaluationSettings(): HasOne
    {
        return $this->hasOne(AppModels::model(AgentEvaluationSettings::class));
    }

    /**
     * @return HasMany<AgentSessionEvaluation, $this>
     */
    public function sessionEvaluations(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentSessionEvaluation::class));
    }

    /**
     * @return HasMany<Reflection, $this>
     */
    public function reflections(): HasMany
    {
        return $this->hasMany(AppModels::model(Reflection::class));
    }

    /**
     * Every side-effecting tool call this agent made or tried to make:
     * see `Services\Agents\Approvals\ActionGate`.
     *
     * @return HasMany<covariant AgentAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentAction::class));
    }

    /**
     * @return HasMany<AgentPlan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentPlan::class));
    }
}
