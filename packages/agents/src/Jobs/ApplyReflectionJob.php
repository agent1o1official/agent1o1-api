<?php

namespace Agent1o1\Agents\Jobs;

use Agent1o1\Agents\Models\Reflection;
use Agent1o1\Agents\ReflectionApplier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Applies one auto-eligible `Reflection`: dispatched by
 * `Services\Agents\ReflectionAnalyzer` when `apply_behavior` is
 * `auto_apply` and the proposal clears the confidence/support bar. A
 * human-triggered "Apply" click goes through `ReflectionApplier` directly
 * instead, so its result is available synchronously to the request.
 */
class ApplyReflectionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public Reflection $reflection)
    {
        $this->onConnection(config('agents.connections.background'));
        $this->onQueue(config('agents.queues.background'));
    }

    public function handle(ReflectionApplier $applier): void
    {
        $applier->apply($this->reflection);
    }

    /**
     * The worker died while applying, so the apply's `Run` is failed here
     * rather than left `running`. The review it belongs to already finished
     * and keeps its own status.
     */
    public function failed(Throwable $e): void
    {
        $this->reflection->reflectionRun?->closeOutFailed($e);
    }
}
