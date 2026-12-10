<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Enums\AgentPlanStatus;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A plan proposed by an agent in Plan mode: see `Ai\Tools\Workspace\SubmitPlanTool`.
 * Each step is `{id, tool, summary, arguments, status}`: `arguments` holds
 * the key values the step commits to (a recipient, a channel), and a call
 * only counts as that step when it matches them. `status` and the decision
 * fields are engine-managed, like `AgentAction`'s.
 */
#[Fillable(['workspace_id', 'agent_id', 'agent_session_id', 'run_id', 'title', 'summary', 'steps'])]
class AgentPlan extends Model
{
    /** @use HasFactory<AgentPlanFactory> */
    use HasFactory, HasUuids;

    public const string STEP_PENDING = 'pending';

    public const string STEP_DONE = 'done';

    public const string STEP_SKIPPED = 'skipped';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'proposed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AgentPlanStatus::class,
            'steps' => 'array',
            'decided_at' => 'datetime',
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
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'agent_session_id');
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Run::class));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return HasMany<AgentAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(AgentAction::class, 'plan_id');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingSteps(): array
    {
        return array_values(array_filter($this->steps ?? [], fn (array $step): bool => ($step['status'] ?? self::STEP_PENDING) === self::STEP_PENDING));
    }
}
