<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Enums\ActionRisk;
use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Enums\ActionVerdict;
use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use App\Models\Runs\NodeRun;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One side-effecting tool call an agent made or tried to make: see the
 * `agent_actions` migration. Written by `ActionGate` when the call is
 * weighed; `status` and the decision fields are engine-managed (set through
 * `forceFill()` by the gate, `ResolveAgentActionsAction` and
 * `AgentActionExecutor`), never mass-assigned from a request.
 */
#[Fillable([
    'workspace_id', 'agent_id', 'agent_session_id', 'run_id', 'node_run_id', 'agent_message_id', 'plan_id',
    'tool_call_id', 'tool_name', 'tool_kind', 'effect', 'arguments', 'outcome', 'reason', 'risk', 'review',
    'approvers', 'requested_at', 'expires_at',
])]
class AgentAction extends Model
{
    /** @use HasFactory<AgentActionFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tool_kind' => ActionToolKind::class,
            'effect' => ActionEffect::class,
            'outcome' => ActionVerdict::class,
            'status' => AgentActionStatus::class,
            'risk' => ActionRisk::class,
            'arguments' => 'array',
            'edited_arguments' => 'array',
            'reason' => 'array',
            'review' => 'array',
            'approvers' => 'array',
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
            'executed_at' => 'datetime',
            'stops_turn' => 'boolean',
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
     * @return BelongsTo<NodeRun, $this>
     */
    public function nodeRun(): BelongsTo
    {
        return $this->belongsTo(NodeRun::class);
    }

    /**
     * @return BelongsTo<AgentMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(AgentMessage::class, 'agent_message_id');
    }

    /**
     * @return BelongsTo<AgentPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AgentPlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * The arguments the call runs with: a reviewer's edit when there is one,
     * otherwise what the model sent.
     *
     * @return array<string, mixed>
     */
    public function effectiveArguments(): array
    {
        return $this->edited_arguments ?? $this->arguments ?? [];
    }

    /**
     * Whether a tool rule named who may decide this call. Only those people
     * (and the workspace's owners and admins) can, so it can't be decided
     * where the decider isn't a known account here: a chat button or an
     * API key.
     */
    public function hasNamedApprovers(): bool
    {
        return ($this->approvers ?? []) !== [];
    }

    /**
     * Whether a person was asked about this call: decided or not. A
     * resumed turn has to hand the SDK a decision for every one of these.
     */
    public function wasAsked(): bool
    {
        return $this->outcome === ActionVerdict::Ask;
    }
}
