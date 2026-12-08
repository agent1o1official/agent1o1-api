<?php

namespace App\Jobs\System;

use App\Enums\Queue;
use App\Enums\RunStatus;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\AgentSessionEvaluation;
use App\Models\Agents\ReflectionRun;
use App\Models\Concerns\HasLifecycle;
use App\Models\Runs\Run;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RuntimeException;

/**
 * Scheduled every five minutes (`routes/console.php`): the durability net
 * for agent work other than a chat turn (that one is `FailStuckAgentTurnsJob`'s):
 * an eval run, a reflection review or apply, a session grading. Each job
 * closes its work out in `failed()`, but a worker killed outright never gets
 * to, and the work's `Run` would stay `running` forever, holding up the
 * record behind it. Once a run has been going far longer than any of those
 * jobs may (the longest, a reflection review, times out at ten minutes), it
 * is closed out the same way `failed()` would have.
 */
class FailStuckAgentWorkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const int STUCK_AFTER_MINUTES = 30;

    public function __construct()
    {
        $this->onQueue(Queue::Maintenance->value);
    }

    public function handle(): void
    {
        $stopped = new RuntimeException('This stopped before finishing. Try again.');

        Run::query()
            ->whereIn('runnable_type', array_map(
                fn (string $model): string => (new $model)->getMorphClass(),
                [AgentEvalRun::class, ReflectionRun::class, AgentSessionEvaluation::class],
            ))
            ->where('status', RunStatus::Running->value)
            ->where('started_at', '<', now()->subMinutes(self::STUCK_AFTER_MINUTES))
            ->with('runnable')
            ->get()
            ->each(function (Run $run) use ($stopped): void {
                $record = $run->runnable;

                // The record fails with its in-flight runs; a run whose record
                // is gone is failed on its own.
                $record !== null && in_array(HasLifecycle::class, class_uses_recursive($record), true)
                    ? $record->closeOutFailed($stopped)
                    : $run->markFailed($stopped);
            });
    }
}
