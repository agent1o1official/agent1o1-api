<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the agent answered for one case, and how each assertion graded.
 * `passed`/`output`/`usage` are engine-written (`EvalRunner`), so they stay
 * out of the fillable list.
 */
#[Fillable(['agent_eval_run_id', 'agent_eval_case_id'])]
class AgentEvalCaseResult extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'passed' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passed' => 'boolean',
            'assertions' => 'array',
            'usage' => 'array',
        ];
    }

    /**
     * @return BelongsTo<AgentEvalRun, $this>
     */
    public function evalRun(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentEvalRun::class), 'agent_eval_run_id');
    }

    /**
     * @return BelongsTo<AgentEvalCase, $this>
     */
    public function evalCase(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentEvalCase::class), 'agent_eval_case_id');
    }
}
