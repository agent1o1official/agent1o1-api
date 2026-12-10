<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A saved set of test cases for one `Agent`: see docs/AGENTS_PLAN.md's
 * "Evals" section.
 */
#[Fillable(['workspace_id', 'agent_id', 'name', 'description', 'run_on_change', 'created_by'])]
class AgentEvalSuite extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'run_on_change' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_on_change' => 'boolean',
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
     * @return HasMany<AgentEvalCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentEvalCase::class))->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<AgentEvalRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentEvalRun::class));
    }
}
