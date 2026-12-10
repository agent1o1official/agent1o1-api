<?php

namespace App\Models\Concerns;

use Agent1o1\Inference\Access\FailureMessage;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Models\Runs\Run;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Throwable;

/**
 * For a record of agent work that runs as one `Run` (or several) of its
 * own: an eval run, a reflection review, a session grading. It moves through
 * running, completed and failed the same way `Run` does, so every such
 * record records its timestamps and failures alike, and a worker that died
 * can be closed out from anywhere (a job's `failed()`, the stuck-run sweep:
 * see `closeOutFailed()`).
 *
 * The using model says which of its statuses and columns mean what
 * (`lifecycle()`), since the tables predate this and differ.
 *
 * @method MorphMany<Run, $this> runs()
 */
trait HasLifecycle
{
    /**
     * The model's statuses for running, completed and failed; the columns
     * that hold when it started and finished (null when the table has
     * none); and the column its failure is written to.
     *
     * @return array{running: BackedEnum, completed: BackedEnum, failed: BackedEnum, started_at: ?string, finished_at: ?string, error: string}
     */
    abstract protected function lifecycle(): array;

    /**
     * @param  array<string, mixed>  $attributes  anything else to record with the status
     */
    public function markRunning(array $attributes = []): static
    {
        return $this->moveTo('running', 'started_at', $attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes  anything else to record with the status
     */
    public function markCompleted(array $attributes = []): static
    {
        return $this->moveTo('completed', 'finished_at', $attributes);
    }

    /**
     * An exception is put into words the way members may see it
     * (`FailureMessage`); a string is stored as given.
     *
     * @param  array<string, mixed>  $attributes  anything else to record with the status
     */
    public function markFailed(Throwable|string $error, array $attributes = []): static
    {
        $message = $error instanceof Throwable ? FailureMessage::for($error) : $error;

        return $this->moveTo('failed', 'finished_at', [$this->lifecycle()['error'] => $message, ...$attributes]);
    }

    /**
     * Whether it has already completed or failed (or ended any other way
     * that isn't still in progress, such as a skipped review).
     */
    public function isFinished(): bool
    {
        $lifecycle = $this->lifecycle();

        return ! in_array($this->refresh()->status, [$lifecycle['running'], ...$this->pendingStatuses()], true);
    }

    /**
     * Closes out work whose process died before it could: the record is
     * failed unless it already finished, and every one of its `Run`s still
     * in flight is failed with it. Safe to call more than once.
     */
    public function closeOutFailed(Throwable $e): void
    {
        if (! $this->isFinished()) {
            $this->markFailed($e);
        }

        $this->runs()
            ->whereIn('status', [RunStatus::Pending, RunStatus::Running])
            ->get()
            ->each(fn (Run $run) => $run->markFailed($e));
    }

    /**
     * Statuses before it started (queued, pending): still unfinished.
     *
     * @return list<BackedEnum>
     */
    private function pendingStatuses(): array
    {
        $status = $this->lifecycle()['running'];

        // @phpstan-ignore arrayValues.list (true for a one-case enum, not for every model's)
        return array_values(array_filter(
            $status::cases(),
            fn (BackedEnum $case): bool => in_array($case->value, ['pending', 'queued'], true),
        ));
    }

    /**
     * @param  'running'|'completed'|'failed'  $state
     * @param  'started_at'|'finished_at'  $timestamp
     * @param  array<string, mixed>  $attributes
     */
    private function moveTo(string $state, string $timestamp, array $attributes): static
    {
        $lifecycle = $this->lifecycle();
        $column = $lifecycle[$timestamp];

        $this->forceFill([
            'status' => $lifecycle[$state],
            ...($column !== null ? [$column => now()] : []),
            ...$attributes,
        ])->save();

        return $this;
    }
}
