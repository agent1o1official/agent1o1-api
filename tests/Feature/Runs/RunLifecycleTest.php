<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Events\RunCompleted;
use Agent1o1\Workflows\Events\RunFailed;
use App\Models\Runs\Run;
use Illuminate\Support\Facades\Event;

it('starts a run', function () {
    $run = Run::factory()->create()->markRunning()->fresh();

    expect($run->status)->toBe(RunStatus::Running)
        ->and($run->started_at)->not->toBeNull();
});

it('completes a run with its output and announces it', function () {
    Event::fake([RunCompleted::class]);

    $run = Run::factory()->create()->markRunning()->markCompleted(['passed' => 3])->fresh();

    expect($run->status)->toBe(RunStatus::Completed)
        ->and($run->output)->toBe(['passed' => 3])
        ->and($run->finished_at)->not->toBeNull();
    Event::assertDispatched(RunCompleted::class, fn (RunCompleted $event): bool => $event->run->is($run));
});

it('keeps the output a run already has when completed without one', function () {
    $run = Run::factory()->create();
    $run->forceFill(['output' => ['text' => 'kept']])->save();

    expect($run->markCompleted()->fresh()->output)->toBe(['text' => 'kept']);
});

it('fails a run with its error and announces it', function () {
    Event::fake([RunFailed::class]);

    $run = Run::factory()->create()->markRunning()->markFailed('The provider timed out.')->fresh();

    expect($run->status)->toBe(RunStatus::Failed)
        ->and($run->error)->toBe('The provider timed out.')
        ->and($run->finished_at)->not->toBeNull();
    Event::assertDispatched(RunFailed::class, fn (RunFailed $event): bool => $event->run->is($run));
});
