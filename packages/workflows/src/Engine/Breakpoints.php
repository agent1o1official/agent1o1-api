<?php

namespace Agent1o1\Workflows\Engine;

use Agent1o1\Toolbox\Runs\RunStateException;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Toolbox\Runs\TriggerType;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\Jobs\ExecuteNodeJob;
use Agent1o1\Workflows\Models\NodeRun;
use Agent1o1\Workflows\Models\Run;
use Illuminate\Support\Facades\DB;

/**
 * Debug-run pauses: a manual run started from the editor can stop before the
 * steps the person marked (`runs.breakpoints`) or, once they choose "Step",
 * before every step (`runs.step_through`). A stopped step sits `paused`
 * holding the settings it is about to run with, and the run stays `running`
 * (like a step awaiting approval) until someone continues or cancels it.
 *
 * Only manual runs pause: breakpoints are only ever set by the editor's run
 * request, never copied to child runs, and a trigger-fired run can't carry
 * them, so a live automation never stops waiting for a debugger.
 */
class Breakpoints
{
    /**
     * How long a paused run waits for someone to continue it before it is
     * cancelled, so a debug run left behind in a closed tab doesn't hold a
     * concurrent-run slot forever.
     */
    public const int IDLE_MINUTES = 30;

    public function shouldPause(Run $run, NodeRun $nodeRun): bool
    {
        if ($run->trigger_type !== TriggerType::Manual->value || $run->parent_run_id !== null) {
            return false;
        }

        return $run->step_through || in_array($nodeRun->key, $run->breakpoints ?? [], true);
    }

    /**
     * Parks a pending step before it runs. `$config` is what the step would
     * run with, already templated and with secrets redacted, kept in
     * `output` so the editor can show it while the run is stopped. Returns
     * false when the step was claimed or cancelled meanwhile.
     *
     * @param  array<string, mixed>  $config
     */
    public function pause(NodeRun $nodeRun, array $config): bool
    {
        return $nodeRun->transitionFrom([NodeRunStatus::Pending], [
            'status' => NodeRunStatus::Paused,
            'output' => ['paused_at_breakpoint' => true, 'config' => $config],
        ]);
    }

    /**
     * Lets every paused step of the run carry on. With `$stepThrough` the run
     * stops again before each step that comes next; without it, only at the
     * next breakpoint. Returns how many steps were let go.
     *
     * @throws RunStateException when the run has finished or nothing is paused
     */
    public function resume(Run $run, bool $stepThrough): int
    {
        $released = DB::transaction(function () use ($run, $stepThrough): array {
            $locked = Run::whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal()) {
                throw RunStateException::alreadyFinished();
            }

            $paused = $locked->nodeRuns()->where('status', NodeRunStatus::Paused)->get();

            if ($paused->isEmpty()) {
                throw RunStateException::notPaused();
            }

            // Saved before any step is let go, so a step that settles at once
            // already sees whether its successors should stop.
            $locked->forceFill(['step_through' => $stepThrough])->save();

            return $paused
                ->filter(fn (NodeRun $nodeRun): bool => $nodeRun->transitionFrom([NodeRunStatus::Paused], [
                    'status' => NodeRunStatus::Pending,
                    'output' => null,
                ]))
                ->all();
        });

        // Dispatched after the commit: with the sync queue driver the step
        // runs inside dispatch(), and it must see the released rows.
        foreach ($released as $nodeRun) {
            ExecuteNodeJob::dispatch($nodeRun->id, pastBreakpoint: true);
        }

        return count($released);
    }

    /**
     * Cancels runs whose steps have sat paused for longer than
     * `IDLE_MINUTES`. Returns how many runs were cancelled.
     */
    public function cancelIdle(RunCanceller $canceller): int
    {
        $runIds = NodeRun::query()
            ->where('status', NodeRunStatus::Paused)
            ->where('updated_at', '<', now()->subMinutes(self::IDLE_MINUTES))
            ->distinct()
            ->pluck('run_id');

        $cancelled = 0;

        foreach (Run::query()->whereIn('id', $runIds)->whereIn('status', RunStatus::inFlight())->get() as $run) {
            $canceller->cancel($run);
            $cancelled++;
        }

        return $cancelled;
    }
}
