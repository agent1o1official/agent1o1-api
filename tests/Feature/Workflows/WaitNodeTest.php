<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\WorkflowRunner;
use App\Jobs\System\ExpireStaleWaitsJob;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

function waitWorkflow(array $waitConfig = []): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();

    $workflow->replaceGraph([
        'nodes' => [
            ['key' => 'w', 'type' => 'wait', 'config' => $waitConfig],
            ['key' => 'after', 'type' => 'transform', 'config' => ['mapping' => []]],
        ],
        'edges' => [['from' => 'w', 'to' => 'after']],
    ]);
    $workflow->publishVersion(publisher: $owner);

    return [$workflow->fresh(), $owner];
}

it('pauses the run with a one-time callback token', function () {
    [$workflow] = waitWorkflow();

    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $waitNode = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w');

    expect($waitNode->status)->toBe(NodeRunStatus::AwaitingCallback);
    expect($waitNode->callback_token)->not->toBeNull();
});

it('resumes via the callback and completes the run', function () {
    [$workflow] = waitWorkflow();

    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $token = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w')->callback_token;

    app(WorkflowRunner::class)->resolveCallback($token, ['approved' => true]);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Completed);
    expect($run->nodeRuns->firstWhere('key', 'w')->output)->toBe(['approved' => true]);
    expect($run->nodeRuns->firstWhere('key', 'w')->callback_token)->toBeNull();
});

it('404s a replayed callback since the token is single-use', function () {
    [$workflow] = waitWorkflow();

    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $token = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w')->callback_token;

    app(WorkflowRunner::class)->resolveCallback($token, []);

    app(WorkflowRunner::class)->resolveCallback($token, []);
})->throws(ModelNotFoundException::class);

it('fails the run when a wait expires with no continue_on_timeout', function () {
    [$workflow] = waitWorkflow(['timeout_seconds' => 1]);

    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $waitNode = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w');
    $waitNode->forceFill(['callback_expires_at' => now()->subMinute()])->save();

    app()->call([new ExpireStaleWaitsJob, 'handle']);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Failed);
    expect($run->nodeRuns->firstWhere('key', 'w')->status)->toBe(NodeRunStatus::Failed);
});

it('completes with timed_out output when continue_on_timeout is set', function () {
    [$workflow] = waitWorkflow(['timeout_seconds' => 1, 'continue_on_timeout' => true]);

    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $waitNode = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w');
    $waitNode->forceFill(['callback_expires_at' => now()->subMinute()])->save();

    app()->call([new ExpireStaleWaitsJob, 'handle']);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Completed);
    expect($run->nodeRuns->firstWhere('key', 'w')->output)->toBe(['timed_out' => true]);
    expect($run->nodeRuns->firstWhere('key', 'after')->status)->toBe(NodeRunStatus::Completed);
});

it('ignores a timeout that lands after the callback already resumed the wait', function () {
    [$workflow] = waitWorkflow(['timeout_seconds' => 60]);
    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $staleWaitNode = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w');

    app(WorkflowRunner::class)->resolveCallback($staleWaitNode->callback_token, ['ok' => true]);
    app(WorkflowRunner::class)->expireWait($staleWaitNode);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Completed);
    expect($run->nodeRuns->firstWhere('key', 'w')->status)->toBe(NodeRunStatus::Completed);
    expect($run->nodeRuns->firstWhere('key', 'w')->output)->toBe(['ok' => true]);
});

it('rejects a callback that arrives after the wait\'s deadline', function () {
    [$workflow] = waitWorkflow(['timeout_seconds' => 60]);
    $run = app(StartWorkflowRunAction::class)->execute($workflow);
    $waitNode = $run->fresh(['nodeRuns'])->nodeRuns->firstWhere('key', 'w');
    $waitNode->forceFill(['callback_expires_at' => now()->subSecond()])->save();

    expect(fn () => app(WorkflowRunner::class)->resolveCallback($waitNode->callback_token, []))
        ->toThrow(ModelNotFoundException::class);

    expect($waitNode->fresh()->status)->toBe(NodeRunStatus::AwaitingCallback);
});
