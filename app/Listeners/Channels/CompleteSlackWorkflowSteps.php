<?php

namespace App\Listeners\Channels;

use Agent1o1\Workflows\Events\RunCancelled;
use Agent1o1\Workflows\Events\RunCompleted;
use Agent1o1\Workflows\Events\RunFailed;
use App\Enums\Queue;
use App\Models\Channels\SlackWorkflowStep;
use App\Models\Runs\Run;
use App\Services\Channels\Slack\SlackWorkflowSteps;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells Slack how a Workflow Builder step ended once its run does: the
 * agent's answer or the workflow's output, else why it couldn't finish.
 * Only runs a step waits on are queued (`shouldQueue()`). Slack's rate
 * limit is retried.
 */
class CompleteSlackWorkflowSteps implements ShouldQueue
{
    public string $queue = Queue::ChannelsOutbound->value;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 30, 60, 120];

    public function __construct(private readonly SlackWorkflowSteps $steps) {}

    public function shouldQueue(RunCompleted|RunFailed|RunCancelled $event): bool
    {
        return SlackWorkflowStep::query()->where('run_id', $event->run->id)->whereNull('completed_at')->exists();
    }

    public function handleCompleted(RunCompleted $event): void
    {
        $this->steps->finish(Run::of($event->run->fresh() ?? $event->run));
    }

    public function handleFailed(RunFailed $event): void
    {
        $this->steps->finish(Run::of($event->run->fresh() ?? $event->run));
    }

    public function handleCancelled(RunCancelled $event): void
    {
        $this->steps->finish(Run::of($event->run->fresh() ?? $event->run));
    }
}
