<?php

namespace App\Models\Runs;

use Agent1o1\Inference\Access\FailureMessage;
use Agent1o1\Toolbox\Runs\RunContext;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Enums\Billing\CreditTransactionType;
use App\Events\Runs\RunCompleted;
use App\Events\Runs\RunFailed;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\AgentSession;
use App\Models\Agents\AgentSessionEvaluation;
use App\Models\Agents\ReflectionRun;
use App\Models\Billing\CreditTransaction;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workflows\WorkflowApproval;
use App\Models\Workflows\WorkflowVersion;
use App\Models\Workspaces\Workspace;
use Closure;
use Database\Factories\Runs\RunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
    /** @use HasFactory<RunFactory> */
    use HasFactory, HasUuids;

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
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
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
        return $this->belongsTo(Workflow::class);
    }

    /**
     * @return BelongsTo<WorkflowVersion, $this>
     */
    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(WorkflowVersion::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parentRun(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_run_id');
    }

    /**
     * The run's public link, when it has (or had) one: see `RunShares`.
     *
     * @return HasOne<RunShare, $this>
     */
    public function share(): HasOne
    {
        return $this->hasOne(RunShare::class);
    }

    /**
     * @return HasMany<self, $this>
     */
    public function childRuns(): HasMany
    {
        return $this->hasMany(self::class, 'parent_run_id');
    }

    /**
     * The run this one was retried from, if any: see `RetryRunAction`.
     *
     * @return BelongsTo<self, $this>
     */
    public function retriedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'retried_from_run_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function retries(): HasMany
    {
        return $this->hasMany(self::class, 'retried_from_run_id');
    }

    /**
     * @return BelongsTo<NodeRun, $this>
     */
    public function parentNode(): BelongsTo
    {
        return $this->belongsTo(NodeRun::class, 'parent_node_id');
    }

    /**
     * @return HasMany<NodeRun, $this>
     */
    public function nodeRuns(): HasMany
    {
        return $this->hasMany(NodeRun::class);
    }

    /**
     * @return HasMany<WorkflowApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * The agent this run was done on behalf of (its chat turn, reflection,
     * chat grading or eval suite) or null for a workflow run. Eager load
     * `withOwnerNames()` first to avoid a query per run.
     */
    public function owningAgent(): ?Agent
    {
        return match (true) {
            $this->runnable instanceof AgentEvalRun => $this->runnable->suite?->agent,
            $this->runnable instanceof AgentSession,
            $this->runnable instanceof ReflectionRun,
            $this->runnable instanceof AgentSessionEvaluation => $this->runnable->agent,
            default => null,
        };
    }

    /**
     * The eager load `owningAgent()` and the run's workflow name need, for
     * `with()` or `load()`.
     *
     * @return array<string, Closure>
     */
    public static function withOwnerNames(): array
    {
        // A run outlives its agent, and history should still name it.
        $agent = ['agent' => fn (BelongsTo $agent) => $agent->withTrashed()];

        return ['runnable' => fn (MorphTo $morph) => $morph->morphWith([
            AgentSession::class => $agent,
            ReflectionRun::class => $agent,
            AgentSessionEvaluation::class => $agent,
            AgentEvalRun::class => ['suite.agent' => fn (BelongsTo $agent) => $agent->withTrashed()],
        ]), 'workflow' => fn (BelongsTo $workflow) => $workflow->withTrashed()->select(['id', 'name'])];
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
        return $query->whereIn('runnable_type', array_unique([(new Workflow)->getMorphClass(), Workflow::class]));
    }

    public function isWorkflowRun(): bool
    {
        return (Relation::getMorphedModel((string) $this->runnable_type) ?? $this->runnable_type) === Workflow::class;
    }

    /**
     * Total credits this run has been billed, covering the three runnable
     * types that map cleanly onto a single run's charges:
     *
     * - A `Workflow` run: the sum of its `nodeRuns`' own
     *   `CreditTransaction`s (call `load('nodeRuns.creditTransaction')`
     *   first to avoid an N+1 per node run).
     * - An `AgentSession` turn: the one `AgentStep` transaction for the
     *   `AgentMessage` this run produced (`output.message_id`).
     * - An `AgentSessionEvaluation` grading or a `ReflectionRun` review: the
     *   one transaction for the runnable this run belongs to (`runnable_id`).
     *
     * Returns null for an `AgentEvalRun` run: that runnable bills one
     * `CreditTransaction` per graded case (`AgentEvalCaseResult`), not one
     * per run, so summing it here would mean joining through eval case
     * results rather than reusing this run's own relations; left for when
     * eval-run reporting needs it.
     *
     * `runnable_type` holds a morph-map alias for runs created through a
     * relation and a class name for ones created directly, so it's resolved
     * to a class before comparing.
     */
    public function totalCreditsUsed(): ?int
    {
        $runnableClass = Relation::getMorphedModel((string) $this->runnable_type) ?? $this->runnable_type;

        return match ($runnableClass) {
            Workflow::class => $this->relationLoaded('nodeRuns')
                ? $this->nodeRuns->loadMissing('creditTransaction')
                    ->sum(fn (NodeRun $nodeRun): int => $nodeRun->creditTransaction->credits ?? 0)
                : $this->nodeRuns()->with('creditTransaction')->get()
                    ->sum(fn (NodeRun $nodeRun): int => $nodeRun->creditTransaction->credits ?? 0),
            AgentSession::class => isset($this->output['message_id'])
                ? $this->creditsFor(CreditTransactionType::AgentStep, $this->output['message_id'])
                : null,
            AgentSessionEvaluation::class => $this->creditsFor(CreditTransactionType::SessionEvaluation, $this->runnable_id),
            ReflectionRun::class => $this->creditsFor(CreditTransactionType::Reflection, $this->runnable_id),
            default => null,
        };
    }

    private function creditsFor(CreditTransactionType $type, string $sourceId): ?int
    {
        return CreditTransaction::query()
            ->where('source_type', $type)
            ->where('source_id', $sourceId)
            ->value('credits');
    }
}
