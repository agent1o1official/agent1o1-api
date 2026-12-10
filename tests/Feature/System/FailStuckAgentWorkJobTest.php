<?php

use Agent1o1\Agents\Enums\EvalRunStatus;
use Agent1o1\Agents\Enums\ReflectionRunStatus;
use Agent1o1\Agents\Jobs\RunReflectionJob;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Jobs\System\FailStuckAgentWorkJob;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\ReflectionRun;
use App\Models\Runs\Run;

function agentWorkRun(ReflectionRun|AgentEvalRun $record, int $startedMinutesAgo, RunStatus $status = RunStatus::Running): Run
{
    $run = $record->runs()->create(['workspace_id' => $record->workspace_id, 'trigger_type' => 'eval']);
    $run->forceFill(['status' => $status, 'started_at' => now()->subMinutes($startedMinutesAgo)])->save();

    return $run;
}

it('closes out agent work left running far longer than its job may take', function () {
    $evalRun = AgentEvalRun::factory()->create()->markRunning();
    $stuck = agentWorkRun($evalRun, FailStuckAgentWorkJob::STUCK_AFTER_MINUTES + 1);

    $review = ReflectionRun::factory()->create()->markRunning();
    $inFlight = agentWorkRun($review, 2);

    app()->call([new FailStuckAgentWorkJob, 'handle']);

    expect($stuck->fresh()->status)->toBe(RunStatus::Failed)
        ->and($stuck->fresh()->error)->toBe('This stopped before finishing. Try again.')
        ->and($evalRun->fresh()->status)->toBe(EvalRunStatus::Failed)
        ->and($inFlight->fresh()->status)->toBe(RunStatus::Running)
        ->and($review->fresh()->status)->toBe(ReflectionRunStatus::Running);
});

it('fails a stuck apply without touching the review it belongs to', function () {
    $review = ReflectionRun::factory()->create()->markRunning()->markCompleted();
    $apply = agentWorkRun($review, FailStuckAgentWorkJob::STUCK_AFTER_MINUTES + 1);

    app()->call([new FailStuckAgentWorkJob, 'handle']);

    expect($apply->fresh()->status)->toBe(RunStatus::Failed)
        ->and($review->fresh()->status)->toBe(ReflectionRunStatus::Completed);
});

it('closes out a review whose worker died', function () {
    $review = ReflectionRun::factory()->create()->markRunning();
    $run = agentWorkRun($review, 1);

    (new RunReflectionJob($review->agent))->failed(new RuntimeException('Job timed out.'));

    expect($review->fresh()->status)->toBe(ReflectionRunStatus::Failed)
        ->and($review->fresh()->skip_reason)->toBe('Job timed out.')
        ->and($run->fresh()->status)->toBe(RunStatus::Failed);
});

it('is scheduled on the maintenance queue', function () {
    expect((new FailStuckAgentWorkJob)->queue)->toBe('system-maintenance');
    $this->artisan('schedule:list')->expectsOutputToContain('FailStuckAgentWorkJob');
});
