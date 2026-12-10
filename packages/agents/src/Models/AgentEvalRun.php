<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Agents\Enums\EvalRunStatus;
use Agent1o1\Agents\Enums\EvalRunTrigger;
use Agent1o1\Toolbox\Runs\HasLifecycle;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One execution of a suite. Like `AgentSession`, this is a `runnable`
 * (`runs.runnable_type = AgentEvalRun::class`) so grading shows up in the
 * workspace's run list and is metered through the same ledger as everything
 * else: an eval that quietly called a model twenty times without appearing
 * anywhere would be the one kind of spend nobody could account for.
 *
 * `status`/`passed`/`failed`/`regressed`/timestamps are written by `EvalRunner`, not
 * mass-assigned: same convention as `Run` and `NodeRun`.
 */
#[Fillable(['workspace_id', 'agent_eval_suite_id', 'agent_version_id', 'trigger', 'triggered_by'])]
class AgentEvalRun extends Model
{
    use BecomesAppModel, HasLifecycle, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'trigger' => 'manual',
        'passed' => 0,
        'failed' => 0,
        'regressed' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EvalRunStatus::class,
            'trigger' => EvalRunTrigger::class,
            'regressed' => 'boolean',
            'passed' => 'integer',
            'failed' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AgentEvalSuite, $this>
     */
    public function suite(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentEvalSuite::class), 'agent_eval_suite_id');
    }

    /**
     * The agent behavior that was graded: see the migration's docblock.
     *
     * @return BelongsTo<AgentVersion, $this>
     */
    public function agentVersion(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentVersion::class));
    }

    /**
     * @return HasMany<AgentEvalCaseResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentEvalCaseResult::class));
    }

    /**
     * @return MorphMany<Run, $this>
     */
    public function runs(): MorphMany
    {
        return $this->morphMany(AppModels::model(Run::class), 'runnable');
    }

    /**
     * See `HasLifecycle`.
     *
     * @return array{running: EvalRunStatus, completed: EvalRunStatus, failed: EvalRunStatus, started_at: ?string, finished_at: ?string, error: string}
     */
    protected function lifecycle(): array
    {
        return [
            'running' => EvalRunStatus::Running,
            'completed' => EvalRunStatus::Completed,
            'failed' => EvalRunStatus::Failed,
            'started_at' => 'started_at',
            'finished_at' => 'finished_at',
            'error' => 'error',
        ];
    }
}
