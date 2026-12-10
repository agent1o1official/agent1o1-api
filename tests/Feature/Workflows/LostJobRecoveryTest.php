<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\Jobs\DispatchNextNodesJob;
use Agent1o1\Workflows\Jobs\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workspaces\Workspace;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Queue;

/**
 * A worker killed mid-job leaves its job reserved; the queue later hands it
 * back and, with a single try, fails it without running it. These tests set
 * up what such a worker leaves behind and fail the job as the queue would.
 */
/**
 * @param  array<int, array<string, mixed>>|Closure(Workspace, User): array<int, array<string, mixed>>  $nodes
 */
function runLeftByLostWorker(array|Closure $nodes, array $edges = []): Run
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph(['nodes' => $nodes instanceof Closure ? $nodes($workspace, $owner) : $nodes, 'edges' => $edges]);
    $workflow->publishVersion(publisher: $owner);

    return Run::factory()->forWorkflow($workflow->fresh())->create(['status' => RunStatus::Running, 'started_at' => now()]);
}

function stepLeftByLostWorker(Run $run, string $key, NodeRunStatus $status, array $attributes = []): NodeRun
{
    return NodeRun::factory()->forRun($run)->create(['key' => $key, 'type' => 'transform', 'status' => $status, 'started_at' => now(), ...$attributes]);
}

function loseJob(ExecuteNodeJob|DispatchNextNodesJob $job): void
{
    $job->failed(new MaxAttemptsExceededException('The job has been attempted too many times.'));
}

it('routes a step interrupted mid-way down its error edge', function () {
    $run = runLeftByLostWorker(
        [['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]], ['key' => 'recovery', 'type' => 'transform', 'config' => ['mapping' => []]]],
        [['from' => 'a', 'to' => 'recovery', 'condition' => 'error']],
    );
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Running);

    loseJob(new ExecuteNodeJob($step->id));

    expect($run->fresh()->status)->toBe(RunStatus::Completed)
        ->and($step->fresh()->status)->toBe(NodeRunStatus::Failed)
        ->and($step->fresh()->error)->toBe('This step stopped before it finished: the server running it was interrupted or the step ran too long.')
        ->and($run->nodeRuns()->where('key', 'recovery')->value('status'))->toBe(NodeRunStatus::Completed);
});

it('fails the run when a step interrupted mid-way has no error edge', function () {
    $run = runLeftByLostWorker([['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]]);
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Running);

    loseJob(new ExecuteNodeJob($step->id));

    expect($run->fresh()->status)->toBe(RunStatus::Failed)
        ->and($run->fresh()->error)->toBe('This step stopped before it finished: the server running it was interrupted or the step ran too long.');
});

it('retries a step interrupted mid-way when it has attempts left', function () {
    $run = runLeftByLostWorker([['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => ['x' => 'input.x'], '_options' => ['max_attempts' => 2]]]]);
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Running, ['max_attempts' => 2]);

    loseJob(new ExecuteNodeJob($step->id));

    expect($step->fresh()->status)->toBe(NodeRunStatus::Completed)
        ->and($step->fresh()->attempt)->toBe(2)
        ->and($run->fresh()->status)->toBe(RunStatus::Completed);
});

it('continues the run when a step finished but its job was lost before queuing the next one', function () {
    $run = runLeftByLostWorker(
        [['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]], ['key' => 'b', 'type' => 'transform', 'config' => ['mapping' => []]]],
        [['from' => 'a', 'to' => 'b']],
    );
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Completed, ['output' => [], 'finished_at' => now()]);

    loseJob(new ExecuteNodeJob($step->id));

    expect($run->nodeRuns()->where('key', 'b')->value('status'))->toBe(NodeRunStatus::Completed)
        ->and($run->fresh()->status)->toBe(RunStatus::Completed);
});

it('runs a step again when its job was lost before the step started', function () {
    $run = runLeftByLostWorker([['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]]);
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Pending, ['started_at' => null]);

    loseJob(new ExecuteNodeJob($step->id));

    expect($step->fresh()->status)->toBe(NodeRunStatus::Completed)
        ->and($run->fresh()->status)->toBe(RunStatus::Completed);
});

it('leaves a loop step alone when its child runs have started', function () {
    $run = runLeftByLostWorker(function (Workspace $workspace, User $owner): array {
        $child = Workflow::factory()->forWorkspace($workspace)->create();
        $child->replaceGraph(['nodes' => [['key' => 'c', 'type' => 'transform', 'config' => ['mapping' => []]]], 'edges' => []]);
        $child->publishVersion(publisher: $owner);

        return [['key' => 'a', 'type' => 'loop', 'config' => ['items_path' => 'input.items', 'workflow_id' => $child->id]]];
    });
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Running, ['type' => 'loop']);
    Run::factory()->forWorkspace($run->workspace)->create(['status' => RunStatus::Running, 'parent_run_id' => $run->id, 'parent_node_id' => $step->id, 'loop_index' => 0]);

    loseJob(new ExecuteNodeJob($step->id));

    expect($step->fresh()->status)->toBe(NodeRunStatus::Running)
        ->and($run->fresh()->status)->toBe(RunStatus::Running);
});

it('queues a lost traversal job once more', function () {
    $run = runLeftByLostWorker([['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]]);
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Completed, ['output' => [], 'finished_at' => now(), 'pending_advance' => true]);
    Queue::fake([DispatchNextNodesJob::class]);

    loseJob(new DispatchNextNodesJob($run->id, $step->id));

    Queue::assertPushed(DispatchNextNodesJob::class, fn (DispatchNextNodesJob $job): bool => $job->afterLoss && $job->runId === $run->id && $job->settledNodeRunId === $step->id);
    expect($run->fresh()->status)->toBe(RunStatus::Running);
});

it('fails the run when its traversal job is lost a second time', function () {
    $run = runLeftByLostWorker([['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]]);
    $step = stepLeftByLostWorker($run, 'a', NodeRunStatus::Completed, ['output' => [], 'finished_at' => now(), 'pending_advance' => true]);
    $job = new DispatchNextNodesJob($run->id, $step->id);
    $job->afterLoss = true;

    loseJob($job);

    expect($run->fresh()->status)->toBe(RunStatus::Failed)
        ->and($run->fresh()->error)->toBe('This run stopped unexpectedly and could not be resumed.');
});
