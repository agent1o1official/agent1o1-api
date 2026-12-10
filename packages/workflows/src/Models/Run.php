<?php

namespace Agent1o1\Workflows\Models;

use Agent1o1\Toolbox\Runs\Run as BaseRun;
use Agent1o1\Toolbox\Support\AppModels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * A run as the workflow engine knows it: the workflow and version it runs,
 * its node runs and approvals, and the step that started it, for a child run.
 */
class Run extends BaseRun
{
    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Workflow::class));
    }

    /**
     * @return BelongsTo<WorkflowVersion, $this>
     */
    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(WorkflowVersion::class));
    }

    /**
     * @return BelongsTo<NodeRun, $this>
     */
    public function parentNode(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(NodeRun::class), 'parent_node_id');
    }

    /**
     * Covariant, so the app's model may narrow it to its own node runs.
     *
     * @return HasMany<covariant NodeRun, $this>
     */
    public function nodeRuns(): HasMany
    {
        return $this->hasMany(AppModels::model(NodeRun::class));
    }

    /**
     * @return HasMany<WorkflowApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class);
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
        return $query->whereIn('runnable_type', array_unique([(new (AppModels::model(Workflow::class)))->getMorphClass(), AppModels::model(Workflow::class)]));
    }

    public function isWorkflowRun(): bool
    {
        return (Relation::getMorphedModel((string) $this->runnable_type) ?? $this->runnable_type) === AppModels::model(Workflow::class);
    }

    /**
     * The run that started this one, as a workflow run.
     *
     * @return BelongsTo<Run, $this>
     */
    public function parentRun(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Run::class), 'parent_run_id');
    }

    /**
     * The runs this one started, as workflow runs.
     *
     * @return HasMany<Run, $this>
     */
    public function childRuns(): HasMany
    {
        return $this->hasMany(AppModels::model(Run::class), 'parent_run_id');
    }

    /**
     * The workflow run for a run another engine's event hands over, which
     * is always the app's run, and so this model, already.
     */
    public static function of(BaseRun $run): self
    {
        return $run instanceof self ? $run : self::query()->findOrFail($run->getKey());
    }
}
