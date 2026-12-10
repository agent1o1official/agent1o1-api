<?php

namespace Agent1o1\Agents\Jobs;

use Agent1o1\Agents\Listeners\ScheduleSessionEvaluation;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Agents\Models\AgentSessionEvaluation;
use Agent1o1\Agents\SessionEvaluator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs `SessionEvaluator` for one `AgentSession`, dispatched with a delay by
 * `Listeners\Agents\ScheduleSessionEvaluation`.
 *
 * `$debounceToken` implements a short debounce so an active chat
 * isn't evaluated prematurely: every turn re-schedules this job with a
 * fresh token stored in cache under the session's key, so only the job
 * carrying the *last* token to be scheduled actually evaluates: any job
 * queued by an earlier turn in the same burst finds its token superseded and
 * exits without doing anything.
 */
class EvaluateAgentSessionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(
        private readonly AgentSession $session,
        private readonly string $debounceToken,
    ) {
        $this->onQueue(config('agents.queues.turns'));
    }

    public function handle(SessionEvaluator $evaluator): void
    {
        if (Cache::get(ScheduleSessionEvaluation::cacheKey($this->session->id)) !== $this->debounceToken) {
            return;
        }

        $evaluator->evaluate($this->session);
    }

    /**
     * Every attempt failed or the worker died mid-grading, so the grading
     * and its `Run` are failed here rather than left `evaluating`.
     */
    public function failed(Throwable $e): void
    {
        AgentSessionEvaluation::query()
            ->where('agent_session_id', $this->session->id)
            ->first()
            ?->closeOutFailed($e);
    }
}
