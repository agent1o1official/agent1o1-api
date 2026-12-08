<?php

namespace App\Models\Channels;

use App\Models\Runs\Run;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\SlackWorkflowStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A Slack Workflow Builder step (`callback_id`: `ask_agent`,
 * `run_workflow`) waiting on its run. `execution_token` is the token Slack
 * gave for this execution, the only one that can complete it.
 */
#[Fillable(['workspace_id', 'connection_type', 'connection_id', 'function_execution_id', 'callback_id', 'execution_token', 'run_id', 'completed_at'])]
class SlackWorkflowStep extends Model
{
    /** @use HasFactory<SlackWorkflowStepFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $hidden = ['execution_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'execution_token' => 'encrypted',
            'completed_at' => 'datetime',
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
     * The Slack app the step runs on (`AssistantSlackInstall`, `SlackAppConnection`).
     *
     * @return MorphTo<Model, $this>
     */
    public function connection(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }
}
