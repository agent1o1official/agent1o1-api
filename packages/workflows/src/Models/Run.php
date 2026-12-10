<?php

namespace Agent1o1\Workflows\Models;

use Agent1o1\Inference\Access\FailureMessage;
use Agent1o1\Toolbox\Runs\RunContext;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Events\RunCompleted;
use Agent1o1\Workflows\Events\RunFailed;
use Agent1o1\Workflows\Models\Concerns\BecomesAppModel;
use Agent1o1\Workflows\Workflows;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Throwable;

/**
 * A single execution of either a `Workflow` (runnable_type = 'workflow')
 * or an `AgentSession` (runnable_type = AgentSession::class, added in
 * docs/AGENTS_PLAN.md): see docs/WORKFLOWS_PLAN.md's `runs` table section for
 * why this stays one shared, polymorphic table rather than two.
 */
#[Fillable([
    'workspace_id', 'runnable_type', 'runnable_id', 'workflow_id', 'workflow_version_id',
    'parent_run_id', 'retried_from_run_id', 'parent_node_id', 'loop_index', 'environment_id', 'trigger_type', 'entry_node_key',
    'breakpoints', 'input', 'triggered_by',
])]
class Run extends Model implements RunContext
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'trigger_type' => 'manual',
        'step_through' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'input' => 'array',
            'output' => 'array',
            'agent_context' => 'array',
            'breakpoints' => 'array',
            'step_through' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function runnable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(Workflow::class));
    }

    /**
     * @return BelongsTo<WorkflowVersion, $this>
     */
    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(WorkflowVersion::class));
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parentRun(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(Run::class), 'parent_run_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function childRuns(): HasMany
    {
        return $this->hasMany(Workflows::model(Run::class), 'parent_run_id');
    }

    /**
     * The run this one was retried from, if any: see `RetryRunAction`.
     *
     * @return BelongsTo<self, $this>
     */
    public function retriedFrom(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(Run::class), 'retried_from_run_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function retries(): HasMany
    {
        return $this->hasMany(Workflows::model(Run::class), 'retried_from_run_id');
    }

    /**
     * @return BelongsTo<NodeRun, $this>
     */
    public function parentNode(): BelongsTo
    {
        return $this->belongsTo(Workflows::model(NodeRun::class), 'parent_node_id');
    }

    /**
     * Covariant, so the app's model may narrow it to its own node runs.
     *
     * @return HasMany<covariant NodeRun, $this>
     */
    public function nodeRuns(): HasMany
    {
        return $this->hasMany(Workflows::model(NodeRun::class));
    }

    /**
     * @return HasMany<WorkflowApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class);
    }

    /**
     * Wall-clock time this run took, or null while it's still running (or
     * never started). Same formula `NodeRunDetailResource` already uses for
     * a single node run.
     */
    public function durationMs(): ?int
    {
        if ($this->started_at === null || $this->finished_at === null) {
            return null;
        }

        return $this->started_at->diffInMilliseconds($this->finished_at);
    }

    /**
     * The run's id, for the nodes that execute in it.
     */
    public function runId(): string
    {
        return $this->id;
    }

    /**
     * The run's workspace, for the nodes that execute in it.
     */
    public function workspaceId(): string
    {
        return $this->workspace_id;
    }

    /**
     * Who started the run, for the nodes that execute in it.
     */
    public function triggeredById(): ?string
    {
        return $this->triggered_by;
    }

    /**
     * How the run was started, for the nodes that execute in it.
     */
    public function triggerType(): string
    {
        return $this->trigger_type;
    }

    /**
     * Starts the run's clock: the one place a run goes `running`.
     */
    public function markRunning(): static
    {
        $this->forceFill(['status' => RunStatus::Running, 'started_at' => now()])->save();

        return $this;
    }

    /**
     * Closes the run as completed and announces it (`RunCompleted`). A null
     * `$output` leaves whatever output the run already holds.
     *
     * @param  array<string, mixed>|null  $output
     */
    public function markCompleted(?array $output = null): static
    {
        $this->forceFill(array_filter([
            'status' => RunStatus::Completed,
            'output' => $output,
            'finished_at' => now(),
        ], fn (mixed $value): bool => $value !== null))->save();

        event(new RunCompleted($this));

        return $this;
    }

    /**
     * Closes the run as failed and announces it (`RunFailed`). An exception
     * is put into words the way members may see it (`FailureMessage`); a
     * string is stored as given, for a caller that already did that.
     */
    public function markFailed(Throwable|string $error): static
    {
        $this->forceFill([
            'status' => RunStatus::Failed,
            'error' => $error instanceof Throwable ? FailureMessage::for($error) : $error,
            'finished_at' => now(),
        ])->save();

        event(new RunFailed($this));

        return $this;
    }

    /**
     * Runs of a workflow only, not the agent work that shares this table
     * (chat turns, evals, reflections, session gradings). `runnable_type`
     * holds the morph alias, or the class name for a run created directly;
     * both are matched, as in `isWorkflowRun()`.
     *
     * @param  Builder<Run>  $query
     * @return Builder<Run>
     */
    public function scopeWorkflowRuns(Builder $query): Builder
    {
        return $query->whereIn('runnable_type', array_unique([(new (Workflows::model(Workflow::class)))->getMorphClass(), Workflows::model(Workflow::class)]));
    }

    public function isWorkflowRun(): bool
    {
        return (Relation::getMorphedModel((string) $this->runnable_type) ?? $this->runnable_type) === Workflows::model(Workflow::class);
    }
}
