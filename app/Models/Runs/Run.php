<?php

namespace App\Models\Runs;

use Agent1o1\Toolbox\Runs\Run as ToolboxRun;
use Agent1o1\Workflows\Models\Run as BaseRun;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\AgentSession;
use App\Models\Agents\AgentSessionEvaluation;
use App\Models\Agents\ReflectionRun;
use App\Models\Billing\CreditTransaction;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workflows\WorkflowVersion;
use App\Models\Workspaces\Workspace;
use Closure;
use Database\Factories\Runs\RunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * A run as the app knows it: the workspace and member it belongs to, its
 * public link, the agent work it may be, and what it was billed.
 *
 * @property-read Workflow|null $workflow
 * @property-read WorkflowVersion|null $workflowVersion
 * @property-read Run|null $parentRun
 * @property-read NodeRun|null $parentNode
 */
class Run extends BaseRun
{
    /** @use HasFactory<RunFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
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
        $agent = match (true) {
            $this->runnable instanceof AgentEvalRun => $this->runnable->suite?->agent,
            $this->runnable instanceof AgentSession,
            $this->runnable instanceof ReflectionRun,
            $this->runnable instanceof AgentSessionEvaluation => $this->runnable->agent,
            default => null,
        };

        return $agent !== null ? Agent::of($agent) : null;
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
        $agent = ['agent' => fn (BelongsTo $agent) => $agent->withoutGlobalScope(SoftDeletingScope::class)];

        return ['runnable' => fn (MorphTo $morph) => $morph->morphWith([
            AgentSession::class => $agent,
            ReflectionRun::class => $agent,
            AgentSessionEvaluation::class => $agent,
            AgentEvalRun::class => ['suite.agent' => fn (BelongsTo $agent) => $agent->withoutGlobalScope(SoftDeletingScope::class)],
        ]), 'workflow' => fn (BelongsTo $workflow) => $workflow->withoutGlobalScope(SoftDeletingScope::class)->select(['id', 'name'])];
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

    /**
     * The app's own run for one the workflows package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(ToolboxRun $run): self
    {
        return $run instanceof self ? $run : self::query()->findOrFail($run->getKey());
    }

    /**
     * Loads the run's steps with what each was billed, for showing the run.
     */
    public function withNodeRunCredits(): self
    {
        return $this->setRelation('nodeRuns', NodeRun::query()->where('run_id', $this->id)->with('creditTransaction')->get());
    }

    /**
     * @return HasMany<NodeRun, $this>
     */
    public function nodeRuns(): HasMany
    {
        return $this->hasMany(NodeRun::class);
    }
}
