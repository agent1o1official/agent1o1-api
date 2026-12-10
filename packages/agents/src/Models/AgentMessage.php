<?php

namespace Agent1o1\Agents\Models;

use Agent1o1\Agents\Enums\AgentMessageRole;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * `usage` (token/credit accounting, same shape as `node_runs.usage`) is
 * engine-managed, not in `#[Fillable]`, written via `forceFill()` after
 * create(), mirroring `NodeRun`'s own convention. So is `paused_state`: set
 * by `AgentRunner` while the turn waits on an approval, cleared when it
 * resumes: see `Ai\Runtime\PauseState`. `stop_reason` is set to
 * `step_limit` on a reply whose turn ran out of steps before it finished:
 * see `Ai\Runtime\StepLimit`. `origin` (who sent a user-role message no
 * person typed) and `citations` (the sources a reply cites,
 * `Services\Agents\KnowledgeCitations`) are engine-managed the same way,
 * as is `reasoning`: the model's thinking behind a reply, kept for the chat to
 * show. It is never sent back to the model or to email, Slack or Teams.
 */
#[Fillable(['agent_session_id', 'role', 'content', 'skill_id', 'tool_calls', 'tool_results', 'tool_call_id'])]
class AgentMessage extends Model
{
    use BecomesAppModel, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => AgentMessageRole::class,
            'tool_calls' => 'array',
            'tool_results' => 'array',
            'paused_state' => 'array',
            'usage' => 'array',
            'origin' => 'array',
            'citations' => 'array',
        ];
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(AgentSession::class), 'agent_session_id');
    }

    /**
     * The skill the person picked for this (user) message, if any.
     *
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(Skill::class));
    }

    /**
     * The calls this (assistant) turn paused on for approval: see
     * `Models\Agents\AgentAction`.
     *
     * @return HasMany<AgentAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(AppModels::model(AgentAction::class));
    }
}
