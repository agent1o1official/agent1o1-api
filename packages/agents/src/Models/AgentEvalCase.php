<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One prompt and the expectations its answer must satisfy. `assertions` is a
 * list of `{type, value}` pairs: see `EvalAssertionType`.
 */
#[Fillable(['agent_eval_suite_id', 'name', 'input', 'assertions', 'sort_order'])]
class AgentEvalCase extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assertions' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AgentEvalSuite, $this>
     */
    public function suite(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentEvalSuite::class), 'agent_eval_suite_id');
    }
}
