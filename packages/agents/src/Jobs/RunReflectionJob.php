<?php

namespace Agent1o1\Agents\Jobs;

use Agent1o1\Agents\Enums\ReflectionRunStatus;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\ReflectionRun;
use Agent1o1\Agents\ReflectionAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Runs one scheduled reflection pass for an agent: dispatched by
 * `Console\Commands\Agents\RunDueReflectionsCommand`.
 */
class RunReflectionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(public Agent $agent)
    {
        $this->onConnection(config('agents.connections.background'));
        $this->onQueue(config('agents.queues.background'));
    }

    public function handle(ReflectionAnalyzer $analyzer): void
    {
        $analyzer->run($this->agent);
    }

    /**
     * The worker died mid-review (a timeout, say), so `ReflectionAnalyzer`
     * never closed it out: the review and its `Run` are failed here rather
     * than left `running`.
     */
    public function failed(Throwable $e): void
    {
        $this->agent->reflectionRuns()
            ->where('status', ReflectionRunStatus::Running)
            ->get()
            ->each(fn (ReflectionRun $reflectionRun) => $reflectionRun->closeOutFailed($e));
    }
}
