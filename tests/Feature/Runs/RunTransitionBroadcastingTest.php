<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Toolbox\Http\Safety\SsrfGuard;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use App\Actions\Agents\ResolveAgentActionsAction;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Events\Runs\NodeRunStateChanged;
use App\Events\Runs\RunStateChanged;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Agents\AgentRunner;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Responses\Data\ToolCall;

/**
 * Transitions claimed with an atomic query-level update bypass the model
 * observers, so each claim broadcasts its new state explicitly. Without
 * that, a watching Runs list or canvas keeps showing the old state.
 */
beforeEach(function () {
    app()->instance(SsrfGuard::class, new SsrfGuard(fn () => ['203.0.113.10']));
    Http::fake(['hooks.acme.test/*' => Http::response(['ok' => true])]);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['autonomy_mode' => AutonomyMode::Ask]);
    $this->agent->toolBindings()->create([
        'node_type' => 'call_api',
        'config' => ['url' => 'https://hooks.acme.test/notify', 'method' => 'POST'],
        'exposed_fields' => ['body'],
    ]);

    $this->approveAll = fn () => app(ResolveAgentActionsAction::class)->execute(
        $this->owner,
        AgentAction::query()->where('status', AgentActionStatus::Pending)->pluck('id')->map(fn (string $id): array => ['action_id' => $id, 'decision' => 'approve'])->all(),
    );
});

it('broadcasts a workflow run failing through the step failure handler', function () {
    Event::fake([RunStateChanged::class]);

    $workflow = Workflow::factory()->forWorkspace($this->workspace)->create();
    $workflow->replaceGraph([
        'nodes' => [
            ['key' => 'a', 'type' => 'call_api', 'config' => ['method' => 'GET', 'url' => 'http://127.0.0.1:1/unreachable', 'timeout_seconds' => 1]],
        ],
        'edges' => [],
    ]);
    $workflow->publishVersion(publisher: $this->owner);

    $run = app(StartWorkflowRunAction::class)->execute($workflow->fresh())->fresh();

    expect($run->status)->toBe(RunStatus::Failed);

    Event::assertDispatched(
        RunStateChanged::class,
        fn (RunStateChanged $event): bool => $event->run->id === $run->id && $event->broadcastWith()['status'] === 'failed',
    );
});

it('broadcasts an agent turn going back to running when it resumes after approval', function () {
    $session = $this->agent->sessions()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id]);

    WorkspaceAgent::fake([new ToolCall('call-1', 'call_api', ['body' => ['text' => 'hi']]), 'Posted it.']);
    app(AgentRunner::class)->run($session, 'Post it.');

    $run = Run::query()->where('runnable_id', $session->id)->sole();
    expect($run->status)->toBe(RunStatus::AwaitingApproval);

    Event::fake([RunStateChanged::class]);

    ($this->approveAll)();

    expect($run->fresh()->status)->toBe(RunStatus::Completed);

    Event::assertDispatched(
        RunStateChanged::class,
        fn (RunStateChanged $event): bool => $event->run->id === $run->id && $event->broadcastWith()['status'] === 'running',
    );
});

it('broadcasts a workflow Agent node going back to running when it resumes after approval', function () {
    WorkspaceAgent::fake([new ToolCall('call-1', 'call_api', ['body' => ['text' => 'from the workflow']]), 'Posted from the workflow.']);

    $workflow = Workflow::factory()->forWorkspace($this->workspace)->create();
    $workflow->replaceGraph([
        'nodes' => [['key' => 'agent', 'type' => 'agent', 'config' => ['agent_id' => $this->agent->id, 'prompt' => 'Post it']]],
        'edges' => [],
    ]);
    $workflow->publishVersion(publisher: $this->owner);

    $run = app(StartWorkflowRunAction::class)->execute($workflow->fresh());
    $nodeRun = $run->fresh(['nodeRuns'])->nodeRuns->sole();
    expect($nodeRun->status)->toBe(NodeRunStatus::AwaitingApproval);

    Event::fake([NodeRunStateChanged::class]);

    ($this->approveAll)();

    expect($nodeRun->fresh()->status)->toBe(NodeRunStatus::Completed);

    Event::assertDispatched(
        NodeRunStateChanged::class,
        fn (NodeRunStateChanged $event): bool => $event->nodeRun->id === $nodeRun->id && $event->broadcastWith()['status'] === 'running',
    );
});
