<?php

namespace Agent1o1\Toolbox\Runs;

use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * One execution of something the platform runs: a workflow, or an agent's
 * turn, eval, reflection or grading (`runnable`). Workflow runs and agent
 * work share the `runs` table (see docs/WORKFLOWS_PLAN.md), which the
 * workflows package creates; this is the part every engine uses, and the
 * workflows package's `Run` adds the workflow's own relations.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $runnable_type
 * @property string|null $runnable_id
 * @property string|null $parent_run_id
 * @property string|null $retried_from_run_id
 * @property string $trigger_type
 * @property RunStatus $status
 * @property array<string, mixed>|null $input
 * @property array<string, mixed>|null $output
 * @property array<string, mixed>|null $agent_context
 * @property string|null $error
 * @property string|null $triggered_by
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'workspace_id', 'runnable_type', 'runnable_id', 'workflow_id', 'workflow_version_id',
    'parent_run_id', 'retried_from_run_id', 'parent_node_id', 'loop_index', 'environment_id', 'trigger_type', 'entry_node_key',
    'breakpoints', 'input', 'triggered_by',
])]
class Run extends Model implements RunContext
{
    use BecomesAppModel, HasUuids;

    protected $table = 'runs';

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
     * @return BelongsTo<covariant self, $this>
     */
    public function parentRun(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Run::class), 'parent_run_id');
    }

    /**
     * @return HasMany<covariant self, $this>
     */
    public function childRuns(): HasMany
    {
        return $this->hasMany(AppModels::model(Run::class), 'parent_run_id');
    }

    /**
     * The run this one was retried from, if any: see `RetryRunAction`.
     *
     * @return BelongsTo<covariant self, $this>
     */
    public function retriedFrom(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Run::class), 'retried_from_run_id');
    }

    /**
     * @return HasMany<covariant self, $this>
     */
    public function retries(): HasMany
    {
        return $this->hasMany(AppModels::model(Run::class), 'retried_from_run_id');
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

        return (int) round($this->started_at->diffInMilliseconds($this->finished_at));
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
     * is put into words the way members may see it (`DescribesFailures`); a
     * string is stored as given, for a caller that already did that.
     */
    public function markFailed(Throwable|string $error): static
    {
        $this->forceFill([
            'status' => RunStatus::Failed,
            'error' => $error instanceof Throwable ? app(DescribesFailures::class)->describe($error) : $error,
            'finished_at' => now(),
        ])->save();

        event(new RunFailed($this));

        return $this;
    }
}
