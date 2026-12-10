<?php

use Agent1o1\Toolbox\Runs\RunStateException;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\WorkflowRunner;
use App\Jobs\System\ExpireStaleWaitsJob;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

/**
 * Three transform steps in a line: a → b → c.
 *
 * @return array{0: Workflow, 1: User}
 */
function breakpointWorkflow(): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();

    $workflow->replaceGraph([
        'nodes' => [
            ['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => ['name' => 'input.name']]],
            ['key' => 'b', 'type' => 'transform', 'config' => ['mapping' => ['copied' => 'nodes.a.name']]],
            ['key' => 'c', 'type' => 'transform', 'config' => ['mapping' => []]],
        ],
        'edges' => [['from' => 'a', 'to' => 'b'], ['from' => 'b', 'to' => 'c']],
    ]);
    $workflow->publishVersion(publisher: $owner);

    return [$workflow->fresh(), $owner];
}

it('stops before a breakpoint step and shows what it will run with', function () {
    [$workflow] = breakpointWorkflow();

    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['b'])->fresh(['nodeRuns']);

    expect($run->status)->toBe(RunStatus::Running)
        ->and($run->nodeRuns->firstWhere('key', 'a')->status)->toBe(NodeRunStatus::Completed)
        ->and($run->nodeRuns->firstWhere('key', 'c'))->toBeNull();

    $paused = $run->nodeRuns->firstWhere('key', 'b');
    expect($paused->status)->toBe(NodeRunStatus::Paused)
        ->and($paused->output)->toBe(['paused_at_breakpoint' => true, 'config' => ['mapping' => ['copied' => 'nodes.a.name']]]);
});

it('runs on to the end when continued', function () {
    [$workflow] = breakpointWorkflow();
    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['b']);

    $released = app(WorkflowRunner::class)->continueFromBreakpoint($run);

    $run = $run->fresh(['nodeRuns']);
    expect($released)->toBe(1)
        ->and($run->status)->toBe(RunStatus::Completed)
        ->and($run->nodeRuns->firstWhere('key', 'b')->output)->toBe(['copied' => 'Ada'])
        ->and($run->nodeRuns->firstWhere('key', 'c')->status)->toBe(NodeRunStatus::Completed);
});

it('stops again before the next step when stepping', function () {
    [$workflow] = breakpointWorkflow();
    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['a']);

    app(WorkflowRunner::class)->continueFromBreakpoint($run, stepThrough: true);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Running)
        ->and($run->step_through)->toBeTrue()
        ->and($run->nodeRuns->firstWhere('key', 'a')->status)->toBe(NodeRunStatus::Completed)
        ->and($run->nodeRuns->firstWhere('key', 'b')->status)->toBe(NodeRunStatus::Paused);

    // Continuing (not stepping) turns stepping off and runs to the end.
    app(WorkflowRunner::class)->continueFromBreakpoint($run);

    expect($run->fresh()->status)->toBe(RunStatus::Completed);
});

it('never stops a run that was not started by hand', function () {
    [$workflow] = breakpointWorkflow();

    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], triggerType: 'webhook', breakpoints: ['b']);

    expect($run->fresh()->status)->toBe(RunStatus::Completed)
        ->and($run->fresh()->breakpoints)->toBeNull();
});

it('refuses to continue a run with nothing stopped', function () {
    [$workflow] = breakpointWorkflow();
    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada']);

    app(WorkflowRunner::class)->continueFromBreakpoint($run);
})->throws(RunStateException::class);

it('cancels a paused step when the run is cancelled', function () {
    [$workflow] = breakpointWorkflow();
    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['b']);

    app(WorkflowRunner::class)->cancel($run);

    $run = $run->fresh(['nodeRuns']);
    expect($run->status)->toBe(RunStatus::Cancelled)
        ->and($run->nodeRuns->firstWhere('key', 'b')->status)->toBe(NodeRunStatus::Cancelled);
});

it('cancels a run left stopped at a breakpoint for too long', function () {
    [$workflow] = breakpointWorkflow();
    $idle = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['b']);

    $this->travel(31)->minutes();
    $recent = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['b']);

    app()->call([new ExpireStaleWaitsJob, 'handle']);

    expect($idle->fresh()->status)->toBe(RunStatus::Cancelled)
        ->and($recent->fresh()->status)->toBe(RunStatus::Running);
});

it('starts a run with breakpoints and steps it over the api', function () {
    [$workflow, $owner] = breakpointWorkflow();
    $workspaceId = $workflow->workspace_id;
    Passport::actingAs($owner);

    $started = $this->postJson("/api/v1/workspaces/{$workspaceId}/workflows/{$workflow->id}/runs", [
        'input' => ['name' => 'Ada'],
        'breakpoints' => ['a'],
    ])->assertStatus(202)->assertJsonPath('data.run.breakpoints', ['a']);

    $runId = $started->json('data.run.id');

    $this->postJson("/api/v1/workspaces/{$workspaceId}/runs/{$runId}/continue", ['mode' => 'step'])
        ->assertOk()
        ->assertJsonPath('data.run.step_through', true);

    $this->postJson("/api/v1/workspaces/{$workspaceId}/runs/{$runId}/continue", ['mode' => 'continue'])
        ->assertOk()
        ->assertJsonPath('data.run.status', 'completed');

    $this->postJson("/api/v1/workspaces/{$workspaceId}/runs/{$runId}/continue", ['mode' => 'continue'])
        ->assertStatus(409);
});

it('rejects an unknown continue mode', function () {
    [$workflow, $owner] = breakpointWorkflow();
    $run = app(StartWorkflowRunAction::class)->execute($workflow, ['name' => 'Ada'], breakpoints: ['a']);
    Passport::actingAs($owner);

    $this->postJson("/api/v1/workspaces/{$workflow->workspace_id}/runs/{$run->id}/continue", ['mode' => 'skip'])
        ->assertStatus(422);
});
