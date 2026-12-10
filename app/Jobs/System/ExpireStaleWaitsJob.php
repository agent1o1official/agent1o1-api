<?php

namespace App\Jobs\System;

use Agent1o1\Workflows\Engine\Breakpoints;
use Agent1o1\Workflows\Engine\RunCanceller;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\WorkflowRunner;
use App\Enums\Queue;
use App\Models\Runs\NodeRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Scheduled every minute (`routes/console.php`): the durability net for a
 * `Wait` node whose `callback_expires_at` has passed with no callback
 * received, mirroring `RetryStuckEventsCommand`'s recovery pattern for
 * trigger events (docs/TRIGGERS_PLAN.md). It also cancels debug runs left
 * stopped at a breakpoint for longer than `Breakpoints::IDLE_MINUTES`.
 */
class ExpireStaleWaitsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct()
    {
        $this->onQueue(Queue::Maintenance->value);
    }

    public function handle(WorkflowRunner $runner, Breakpoints $breakpoints, RunCanceller $canceller): void
    {
        $breakpoints->cancelIdle($canceller);

        NodeRun::query()
            ->where('status', NodeRunStatus::AwaitingCallback)
            ->whereNotNull('callback_expires_at')
            ->where('callback_expires_at', '<', now())
            ->each(fn (NodeRun $nodeRun) => $runner->expireWait($nodeRun));
    }
}
