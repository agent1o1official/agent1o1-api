<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Enums\ReflectionStatus;
use Agent1o1\Agents\Enums\ReflectionType;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\ReflectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One proposed improvement: see the migration's docblock. `status` and
 * `applied_run_id` are engine-managed: written by
 * `Services\Agents\ReflectionApplier` via `forceFill()`, never mass-assigned,
 * so a client can't mark its own suggestion "applied" without the apply
 * actually having happened.
 */
#[Fillable([
    'workspace_id', 'agent_id', 'reflection_run_id', 'type', 'title', 'rationale',
    'evidence', 'confidence', 'support_count', 'proposed_prompt', 'target_skill_id',
])]
class Reflection extends Model
{
    /** @use HasFactory<ReflectionFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'confidence' => 0,
        'support_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReflectionType::class,
            'status' => ReflectionStatus::class,
            'evidence' => 'array',
            'confidence' => 'integer',
            'support_count' => 'integer',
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
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * @return BelongsTo<ReflectionRun, $this>
     */
    public function reflectionRun(): BelongsTo
    {
        return $this->belongsTo(ReflectionRun::class);
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function targetSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'target_skill_id');
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function appliedRun(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Run::class), 'applied_run_id');
    }
}
