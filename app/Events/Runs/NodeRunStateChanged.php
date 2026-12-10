<?php

namespace App\Events\Runs;

use Agent1o1\Workflows\Enums\NodeRunStatus;
use App\Broadcasting\Channels;
use App\Broadcasting\StateEvent;
use App\Models\Runs\NodeRun;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Str;

/**
 * One step of a run changed state: what lights a node up on an open canvas.
 * Broadcast only on the run's own channel, never the workspace-wide one: a
 * fan-out graph can settle dozens of nodes a second, which a runs *list* has
 * no use for.
 *
 * `output` is deliberately excluded: it can be megabytes (an API node's
 * response body) and is fetched on demand from the node-run detail endpoint
 * when a node is actually opened. `error` is cut to `ERROR_LIMIT` characters
 * for the same reason.
 *
 * A step that moves on before its queued broadcast runs is superseded: only
 * its newest state is sent, and a terminal state always is.
 */
class NodeRunStateChanged extends StateEvent
{
    /**
     * Most characters of the step's error sent on the wire.
     */
    public const int ERROR_LIMIT = 1000;

    /**
     * Snapshotted at construction for the same reason as
     * `RunStateChanged`: a queued broadcast re-fetches its model, and a node
     * that went running → completed before the job ran would never be seen
     * running.
     *
     * @var array{id: string, run_id: string, key: string, type: string, status: string, attempt: int|null, error: string|null, started_at: string|null, finished_at: string|null}
     */
    private array $payload;

    public function __construct(public readonly NodeRun $nodeRun)
    {
        $this->payload = [
            'id' => $nodeRun->id,
            'run_id' => $nodeRun->run_id,
            'key' => $nodeRun->key,
            'type' => $nodeRun->type,
            'status' => $nodeRun->status->value,
            'attempt' => $nodeRun->attempt,
            'error' => $nodeRun->error === null ? null : Str::limit($nodeRun->error, self::ERROR_LIMIT),
            'started_at' => $nodeRun->started_at?->toIso8601String(),
            'finished_at' => $nodeRun->finished_at?->toIso8601String(),
        ];

        parent::__construct();
    }

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::run($this->nodeRun->run))];
    }

    public function broadcastAs(): string
    {
        return 'node-run.state-changed';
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
        return "node-run:{$this->payload['id']}";
    }

    protected function isFinal(): bool
    {
        return NodeRunStatus::from($this->payload['status'])->isTerminal();
    }
}
