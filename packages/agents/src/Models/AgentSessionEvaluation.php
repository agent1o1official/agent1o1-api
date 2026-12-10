<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Agents\Enums\SessionEvaluationGrade;
use Agent1o1\Agents\Enums\SessionEvaluationStatus;
use Agent1o1\Toolbox\Runs\HasLifecycle;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * The latest automatic QA grading of one `AgentSession`: see
 * `Services\Agents\SessionEvaluator` and the migration's docblock.
 * `status`/`grade`/result columns are engine-managed: written by
 * `SessionEvaluator` via `forceFill()`, never mass-assigned, same convention
 * as `AgentEvalRun`.
 */
#[Fillable(['workspace_id', 'agent_id', 'agent_session_id'])]
class AgentSessionEvaluation extends Model
{
    use BecomesAppModel, HasLifecycle, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'queued',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SessionEvaluationStatus::class,
            'grade' => SessionEvaluationGrade::class,
            'criteria_results' => 'array',
            'data_results' => 'array',
            'applied_tags' => 'array',
            'usage' => 'array',
            'evaluated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Agent::class));
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentSession::class), 'agent_session_id');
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
     * A grading has no start or finish columns: `evaluated_at` is when a
     * grade was given, set by `SessionEvaluator` on success only.
     *
     * @return array{running: SessionEvaluationStatus, completed: SessionEvaluationStatus, failed: SessionEvaluationStatus, started_at: ?string, finished_at: ?string, error: string}
     */
    protected function lifecycle(): array
    {
        return [
            'running' => SessionEvaluationStatus::Evaluating,
            'completed' => SessionEvaluationStatus::Completed,
            'failed' => SessionEvaluationStatus::Failed,
            'started_at' => null,
            'finished_at' => null,
            'error' => 'error',
        ];
    }
}
