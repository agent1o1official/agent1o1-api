<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Enums\ReflectionRunStatus;
use Agent1o1\Toolbox\Runs\HasLifecycle;
use Agent1o1\Toolbox\Runs\Run;
use Agent1o1\Toolbox\Support\AppModels;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\ReflectionRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One execution of `Services\Agents\ReflectionAnalyzer` over an agent's
 * recent conversation history. `status`/counters/timestamps are
 * engine-managed (written by `ReflectionAnalyzer` via `forceFill()`, not
 * mass-assigned) same convention as `AgentEvalRun`.
 */
#[Fillable(['workspace_id', 'agent_id'])]
class ReflectionRun extends Model
{
    /** @use HasFactory<ReflectionRunFactory> */
    use HasFactory, HasLifecycle, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'sessions_analyzed_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReflectionRunStatus::class,
            'sessions_analyzed_count' => 'integer',
            'usage' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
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
     * @return HasMany<Reflection, $this>
     */
    public function reflections(): HasMany
    {
        return $this->hasMany(Reflection::class);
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
     * A failed review keeps its reason in `skip_reason`, as before.
     *
     * @return array{running: ReflectionRunStatus, completed: ReflectionRunStatus, failed: ReflectionRunStatus, started_at: ?string, finished_at: ?string, error: string}
     */
    protected function lifecycle(): array
    {
        return [
            'running' => ReflectionRunStatus::Running,
            'completed' => ReflectionRunStatus::Completed,
            'failed' => ReflectionRunStatus::Failed,
            'started_at' => 'started_at',
            'finished_at' => 'finished_at',
            'error' => 'skip_reason',
        ];
    }
}
