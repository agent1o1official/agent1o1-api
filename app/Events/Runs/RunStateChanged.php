<?php

namespace App\Events\Runs;

use Agent1o1\Toolbox\Runs\RunStatus;
use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use App\Models\Runs\Run;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Str;

/**
 * A `Run` entered a new status. Fired from `RunObserver` rather than from the
 * engine, so every path that moves a run: `StartWorkflowRunAction`,
 * `GraphAdvancer::finishIfDone()`, `StepFailureHandler::failRun()`,
 * `WorkflowRunner::cancel()`, `AgentRunner`: publishes without having to
 * remember to.
 *
 * Distinct from the domain events `RunCompleted`/`RunFailed`/`RunCancelled`,
 * which exist for server-side listeners (billing, notifications) and carry
 * the whole model. This one is the wire format: a small, stable payload aimed
 * at a browser. `error` is cut to `ERROR_LIMIT` characters; the full text is
 * on the run over the REST API.
 */
class RunStateChanged extends StateEvent
{
    /**
     * Most characters of the run's error sent on the wire.
     */
    public const int ERROR_LIMIT = 1000;

    /**
     * The state at the moment the transition happened.
     *
     * Captured in the constructor rather than read in `broadcastWith()`:
     * broadcasts are queued, `SerializesModels` re-fetches the model when the
     * job runs, and a run that moved pending → running → completed in
     * milliseconds would otherwise broadcast "completed" three times and
     * never show the states in between.
     *
     * @var array{id: string, workflow_id: string|null, runnable_type: string|null, runnable_id: string|null, status: string, error: string|null, started_at: string|null, finished_at: string|null}
     */
    private array $payload;

    public function __construct(public readonly Run $run)
    {
        $this->payload = [
            'id' => $run->id,
            'workflow_id' => $run->workflow_id,
            'runnable_type' => $run->runnable_type,
            'runnable_id' => $run->runnable_id,
            'status' => $run->status->value,
            'error' => $run->error === null ? null : Str::limit($run->error, self::ERROR_LIMIT),
            'started_at' => $run->started_at?->toIso8601String(),
            'finished_at' => $run->finished_at?->toIso8601String(),
        ];

        parent::__construct();
    }

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [
            new PrivateChannel(Channels::workspaceRuns($this->run->workspace_id)),
            new PrivateChannel(Channels::run($this->run)),
        ];
    }

    public function broadcastAs(): string
    {
        return 'run.state-changed';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return $this->payload;
    }

    protected function supersedeKey(): ?string
    {
        return "run:{$this->payload['id']}";
    }

    protected function isFinal(): bool
    {
        return RunStatus::from($this->payload['status'])->isTerminal();
    }
}
