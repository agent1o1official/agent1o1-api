<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use App\Actions\Workflows\StartWorkflowRunAction;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workflows\WorkflowApproval;
use App\Services\Workflows\Engine\GraphAdvancer;
use App\Services\Workflows\Engine\StepFailureHandler;
use App\Services\Workflows\Engine\SubWorkflowCoordinator;
use App\Services\Workflows\GraphValidator;
use App\Services\Workflows\WorkflowRunner;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Queue;

it('lets exactly one of two workers claim the same pending node', function () {
    $nodeRun = NodeRun::factory()->create();
    $first = NodeRun::find($nodeRun->id);
    $second = NodeRun::find($nodeRun->id);

    $claim = ['status' => NodeRunStatus::Running, 'started_at' => now()];

    expect($first->transitionFrom([NodeRunStatus::Pending], $claim))->toBeTrue()
        ->and($second->transitionFrom([NodeRunStatus::Pending], $claim))->toBeFalse()
        ->and($second->status)->toBe(NodeRunStatus::Running);
});

it('does not let a finishing worker overwrite a cancelled node', function () {
    $nodeRun = NodeRun::factory()->create(['status' => NodeRunStatus::Cancelled]);
    $worker = NodeRun::find($nodeRun->id);
    $worker->status = NodeRunStatus::Running;

    $settled = $worker->transitionFrom([NodeRunStatus::Running], ['status' => NodeRunStatus::Completed, 'finished_at' => now()]);

    expect($settled)->toBeFalse()
        ->and($nodeRun->fresh()->status)->toBe(NodeRunStatus::Cancelled);
});

it('keeps a cancelled run cancelled when a node failure arrives afterwards', function () {
    $run = Run::factory()->create(['status' => RunStatus::Cancelled, 'finished_at' => now()]);
    $nodeRun = NodeRun::factory()->forRun($run)->create(['status' => NodeRunStatus::Failed, 'error' => 'boom']);

    app(StepFailureHandler::class)->routeFailureOrFailRun($run, $nodeRun, ['nodes' => [], 'edges' => []]);

    expect($run->fresh()->status)->toBe(RunStatus::Cancelled);
});

it('does not complete a run while a settled node still owes its successors', function () {
    $run = Run::factory()->create(['status' => RunStatus::Running]);
    $nodeRun = NodeRun::factory()->forRun($run)->completed()->create(['pending_advance' => true]);

    app(GraphAdvancer::class)->finishIfDone($run);

    expect($run->fresh()->status)->toBe(RunStatus::Running);

    $nodeRun->forceFill(['pending_advance' => false])->save();
    app(GraphAdvancer::class)->finishIfDone($run);

    expect($run->fresh()->status)->toBe(RunStatus::Completed);
});

it('persists a node\'s retry options on its run row', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph([
        'nodes' => [['key' => 'start', 'type' => 'transform', 'config' => ['mapping' => [], '_options' => ['max_attempts' => 3, 'retry_delay_seconds' => 7]]]],
        'edges' => [],
    ]);
    $workflow->publishVersion(publisher: $owner);

    $run = app(StartWorkflowRunAction::class)->execute($workflow->fresh());

    $nodeRun = $run->nodeRuns()->where('key', 'start')->sole();

    expect($nodeRun->max_attempts)->toBe(3)
        ->and($nodeRun->retry_delay_seconds)->toBe(7);
});

it('rejects a per-step timeout it cannot enforce', function () {
    $errors = app(GraphValidator::class)->validate(
        [['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => [], '_options' => ['timeout_seconds' => 5]]]],
        [],
    );

    expect($errors)->toContain("Node 'a': _options.timeout_seconds is not supported; a running node cannot be interrupted.");
});

/**
 * Cancels the run in the gap between a node's claim and what the node does
 * next, the window a cancellation from another process can land in.
 */
function cancelRunOnceNodeIsClaimed(string $nodeKey): void
{
    NodeRun::updated(function (NodeRun $nodeRun) use ($nodeKey): void {
        if ($nodeRun->key === $nodeKey && $nodeRun->status === NodeRunStatus::Running && $nodeRun->wasChanged('status')) {
            app(WorkflowRunner::class)->cancel($nodeRun->run);
        }
    });
}

/**
 * @param  callable(string): array<int, array<string, mixed>>  $parentNodes  the parent's nodes, given the child workflow's id
 * @return array{0: Workflow, 1: Workflow}
 */
function parentAndChildWorkflows(callable $parentNodes): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);

    $child = Workflow::factory()->forWorkspace($workspace)->create();
    $child->replaceGraph(['nodes' => [['key' => 'c', 'type' => 'transform', 'config' => ['mapping' => []]]], 'edges' => []]);
    $child->publishVersion(publisher: $owner);

    $parent = Workflow::factory()->forWorkspace($workspace)->create();
    $parent->replaceGraph(['nodes' => $parentNodes($child->id), 'edges' => []]);
    $parent->publishVersion(publisher: $owner);

    return [$parent->fresh(), $child->fresh()];
}

it('does not ask for an approval on a run cancelled after the step was claimed', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph(['nodes' => [['key' => 'gate', 'type' => 'human_approval', 'config' => []]], 'edges' => []]);
    $workflow->publishVersion(publisher: $owner);
    cancelRunOnceNodeIsClaimed('gate');

    $run = app(StartWorkflowRunAction::class)->execute($workflow->fresh());

    $gate = $run->nodeRuns()->where('key', 'gate')->sole();
    expect($run->fresh()->status)->toBe(RunStatus::Cancelled);
    expect($gate->status)->toBe(NodeRunStatus::Cancelled);
    expect(WorkflowApproval::where('node_run_id', $gate->id)->exists())->toBeFalse();
});

it('does not hand out a callback URL on a run cancelled after the wait was claimed', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph(['nodes' => [['key' => 'w', 'type' => 'wait', 'config' => []]], 'edges' => []]);
    $workflow->publishVersion(publisher: $owner);
    cancelRunOnceNodeIsClaimed('w');

    $run = app(StartWorkflowRunAction::class)->execute($workflow->fresh());

    $wait = $run->nodeRuns()->where('key', 'w')->sole();
    expect($wait->status)->toBe(NodeRunStatus::Cancelled);
    expect($wait->callback_token)->toBeNull();
});

it('does not start a child run for a sub-workflow step cancelled after its claim', function () {
    [$parent, $child] = parentAndChildWorkflows(fn (string $childId) => [
        ['key' => 'sub', 'type' => 'subflow', 'config' => ['workflow_id' => $childId]],
    ]);
    cancelRunOnceNodeIsClaimed('sub');

    $run = app(StartWorkflowRunAction::class)->execute($parent);

    expect($run->nodeRuns()->where('key', 'sub')->sole()->status)->toBe(NodeRunStatus::Cancelled);
    expect(Run::where('workflow_id', $child->id)->exists())->toBeFalse();
});

it('does not start a child run for a loop step cancelled after its claim', function () {
    [$parent, $child] = parentAndChildWorkflows(fn (string $childId) => [
        ['key' => 'loop', 'type' => 'loop', 'config' => ['items_path' => 'input.items', 'workflow_id' => $childId]],
    ]);
    cancelRunOnceNodeIsClaimed('loop');

    $run = app(StartWorkflowRunAction::class)->execute($parent, ['items' => [1, 2]]);

    expect($run->nodeRuns()->where('key', 'loop')->sole()->status)->toBe(NodeRunStatus::Cancelled);
    expect(Run::where('workflow_id', $child->id)->exists())->toBeFalse();
});

it('advances the parent once when a sub-workflow\'s completion is delivered twice', function () {
    [$parent] = parentAndChildWorkflows(fn (string $childId) => [
        ['key' => 'sub', 'type' => 'subflow', 'config' => ['workflow_id' => $childId]],
    ]);
    $run = Run::factory()->forWorkflow($parent)->create(['status' => RunStatus::Running]);
    $subNode = NodeRun::factory()->forRun($run)->create(['key' => 'sub', 'type' => 'subflow', 'status' => NodeRunStatus::Running]);
    $childRun = Run::factory()->completed()->create(['output' => ['c' => []], 'parent_node_id' => $subNode->id]);
    $staleCopy = NodeRun::find($subNode->id);
    Queue::fake([DispatchNextNodesJob::class]);

    app(SubWorkflowCoordinator::class)->resume($childRun, $subNode);
    app(SubWorkflowCoordinator::class)->resume($childRun, $staleCopy);

    expect($subNode->fresh()->status)->toBe(NodeRunStatus::Completed);
    Queue::assertPushed(DispatchNextNodesJob::class, 1);
});
