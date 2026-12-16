<?php

use App\Actions\Workflows\RetryRunAction;
use App\Actions\Workflows\StartWorkflowRunAction;
use App\Enums\NodeRunStatus;
use App\Enums\RunStatus;
use App\Jobs\System\ExpireStaleWaitsJob;
use App\Jobs\System\FailStuckNodeRunsJob;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Jobs\Workflows\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workflows\WorkflowApproval;
use App\Services\Workflows\Engine\GraphAdvancer;
use App\Services\Workflows\WorkflowRunner;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);

    $this->flow = function (array $nodes, array $edges = []): Workflow {
        $workflow = Workflow::factory()->forWorkspace($this->workspace)->create();
        $workflow->replaceGraph([
            'nodes' => collect($nodes)->map(fn (array $node, string $key): array => ['key' => $key, 'type' => $node[0], 'config' => $node[1]])->values()->all(),
            'edges' => array_map(fn (array $edge): array => ['from' => $edge[0], 'to' => $edge[1], 'condition' => $edge[2] ?? null], $edges),
        ]);
        $workflow->publishVersion(publisher: $this->owner);

        return $workflow->fresh();
    };
    $this->run = fn (Workflow $workflow, array $input = []): Run => app(StartWorkflowRunAction::class)->execute($workflow, $input)->fresh();
    $this->steps = fn (Run $run): array => $run->nodeRuns()->get()->mapWithKeys(fn (NodeRun $step): array => [$step->key => $step->status->value])->sortKeys()->all();

    $this->ok = ['transform', ['mapping' => []]];
    $this->broken = fn (array $options = []): array => ['math', ['operation' => 'divide', 'a' => '1', 'b' => '0', '_options' => $options]];
});

it('runs the step where the branches of a router meet again, whichever was taken', function (string $plan, array $steps) {
    $router = ['router', ['conditions' => [['path' => 'input.plan', 'operator' => 'equals', 'value' => 'pro', 'result' => 'paid']]]];
    $run = ($this->run)(($this->flow)(
        ['route' => $router, 'paid' => $this->ok, 'extra' => $this->ok, 'free' => $this->ok, 'after' => $this->ok],
        [['route', 'paid', 'paid'], ['route', 'free', 'default'], ['paid', 'extra'], ['extra', 'after'], ['free', 'after']],
    ), ['plan' => $plan]);

    expect($run->status)->toBe(RunStatus::Completed)->and(($this->steps)($run))->toBe($steps);
})->with([
    ['pro', ['after' => 'completed', 'extra' => 'completed', 'free' => 'skipped', 'paid' => 'completed', 'route' => 'completed']],
    ['basic', ['after' => 'completed', 'extra' => 'skipped', 'free' => 'completed', 'paid' => 'skipped', 'route' => 'completed']],
]);

it('runs an error handler only when its step fails', function (bool $fails, array $steps) {
    $run = ($this->run)(($this->flow)(
        ['work' => $fails ? ($this->broken)() : $this->ok, 'alert' => $this->ok, 'after' => $this->ok],
        [['work', 'alert', 'error'], ['work', 'after'], ['alert', 'after']],
    ));

    expect($run->status)->toBe(RunStatus::Completed)->and(($this->steps)($run))->toBe($steps);
})->with([
    'it worked' => [false, ['after' => 'completed', 'alert' => 'skipped', 'work' => 'completed']],
    'it failed' => [true, ['after' => 'completed', 'alert' => 'completed', 'work' => 'failed']],
]);

it('does not start an error handler while its step still waits, and never carries on past a rejection', function () {
    $run = ($this->run)(($this->flow)(
        ['ask' => ['human_approval', ['_options' => ['continue_on_error' => true]]], 'yes' => $this->ok],
        [['ask', 'yes']],
    ));
    $handled = ($this->run)(($this->flow)(['ask' => ['human_approval', []], 'no' => $this->ok], [['ask', 'no', 'error']]));

    expect(($this->steps)($handled))->toBe(['ask' => 'awaiting_approval']);

    foreach (WorkflowApproval::all() as $approval) {
        app(WorkflowRunner::class)->resolveApproval($approval, false, $this->owner);
    }

    expect($run->fresh()->status)->toBe(RunStatus::Failed)
        ->and(($this->steps)($run))->toBe(['ask' => 'failed'])
        ->and(($this->steps)($handled))->toBe(['ask' => 'failed', 'no' => 'completed']);
});

it('still starts at a step an error edge leads back to', function () {
    $graph = fn (array $edges): array => ['nodes' => array_map(fn (string $key): array => ['key' => $key, 'type' => 'transform', 'config' => []], ['a', 'b', 'c']), 'edges' => $edges];
    $edge = fn (string $from, string $to, ?string $condition = null): array => ['from' => $from, 'to' => $to, 'condition' => $condition];

    expect(GraphAdvancer::entryKeys($graph([$edge('a', 'b'), $edge('b', 'a', 'error'), $edge('b', 'c', 'error')])))->toBe(['a']);
});

it('reaches a merge past a step set to carry on when it fails', function () {
    $run = ($this->run)(($this->flow)(
        ['bad' => ($this->broken)(['continue_on_error' => true]), 'merge' => ['join_paths', []], 'after' => $this->ok],
        [['bad', 'merge'], ['merge', 'after']],
    ));

    expect(($this->steps)($run))->toBe(['after' => 'completed', 'bad' => 'failed', 'merge' => 'completed']);
});

it('retries a sub-workflow, and carries on past it or a loop when set to', function (string $type, int $children) {
    $child = ($this->flow)(['bad' => ($this->broken)()]);
    $config = ['workflow_id' => $child->id, 'items_path' => 'input.list', '_options' => ['max_attempts' => 2, 'continue_on_error' => true]];
    $run = ($this->run)(($this->flow)(['outer' => [$type, $config], 'after' => $this->ok], [['outer', 'after']]), ['list' => [1]]);

    expect($run->status)->toBe(RunStatus::Completed)
        ->and(($this->steps)($run))->toBe(['after' => 'completed', 'outer' => 'failed'])
        ->and(Run::where('parent_run_id', $run->id)->count())->toBe($children);
})->with([['subflow', 2], ['loop', 1]]);

it('stops a workflow that would run itself', function () {
    $workflow = ($this->flow)(['again' => ['subflow', ['workflow_id' => '{{ input.next }}', 'input' => ['next' => '{{ input.next }}']]]]);
    $run = ($this->run)($workflow, ['next' => $workflow->id]);

    expect($run->status)->toBe(RunStatus::Failed)
        ->and($run->error)->toContain('without end')
        ->and(Run::count())->toBe(1);
});

it('lets a step in loop mode use the steps before it and the run input', function () {
    $run = ($this->run)(($this->flow)([
        'before' => ['string', ['operation' => 'trim', 'text' => 'Hello']],
        'each' => ['string', ['operation' => 'trim', 'text' => '{{ nodes.before.result }} {{ input.mood }} {{ input.item }}', '_loop' => ['items_path' => 'input.list']]],
    ], [['before', 'each']]), ['list' => ['ana'], 'mood' => 'dear']);

    expect($run->nodeRuns()->where('key', 'each')->sole()->output['results'][0]['item']['result'])->toBe('Hello dear ana');
});

it('runs a side branch again that was cancelled when retrying from a step', function () {
    $first = ($this->run)(($this->flow)(
        ['start' => $this->ok, 'side' => ['wait', []], 'ask' => ['human_approval', []], 'merge' => ['join_paths', []], 'after' => $this->ok],
        [['start', 'side'], ['start', 'ask'], ['side', 'merge'], ['ask', 'merge'], ['merge', 'after']],
    ));
    app(WorkflowRunner::class)->resolveApproval(WorkflowApproval::sole(), false, $this->owner);
    $retry = app(RetryRunAction::class)->execute($first->fresh(), $this->owner, 'ask');

    expect(($this->steps)($retry))->toBe(['ask' => 'awaiting_approval', 'side' => 'awaiting_callback', 'start' => 'completed']);

    app(WorkflowRunner::class)->resolveApproval(WorkflowApproval::where('run_id', $retry->id)->sole(), true, $this->owner);
    app(WorkflowRunner::class)->resolveCallback($retry->nodeRuns()->where('key', 'side')->sole()->callback_token);

    expect($retry->fresh()->status)->toBe(RunStatus::Completed)->and(($this->steps)($retry)['after'])->toBe('completed');
});

it('moves on a run whose queued work was lost, unless that was long ago', function (string $lost, int $minutes, RunStatus $status) {
    $workflow = ($this->flow)(['a' => $this->ok, 'b' => $this->ok], [['a', 'b']]);
    $queue = Queue::getFacadeRoot();
    Queue::fake();
    $run = ($this->run)($workflow);

    if ($lost !== 'the start') {
        $run->nodeRuns()->create(['key' => 'a', 'type' => 'transform', 'input' => []])->forceFill($lost === 'a step' ? [] : ['status' => NodeRunStatus::Completed, 'output' => [], 'finished_at' => now(), 'pending_advance' => $lost === 'moving on'])->save();
    }

    Queue::swap($queue);
    $this->travel($minutes)->minutes();
    app()->call([new FailStuckNodeRunsJob, 'handle']);

    expect($run->fresh()->status)->toBe($status);
})->with(['the start', 'a step', 'moving on', 'what came next'])->with([[5, RunStatus::Running], [20, RunStatus::Completed], [60 * 30, RunStatus::Running]]);

it('tells a loop or sub-workflow step its runs finished when that was lost', function (string $type) {
    $child = ($this->flow)(['hold' => ['wait', []]]);
    $run = ($this->run)(($this->flow)(['outer' => [$type, ['workflow_id' => $child->id, 'items_path' => 'input.list', 'max_concurrent' => 2]], 'after' => $this->ok], [['outer', 'after']]), ['list' => [1, 2]]);
    Run::where('parent_run_id', $run->id)->update(['status' => RunStatus::Completed, 'finished_at' => now(), 'output' => '{}']);

    $this->travel(20)->minutes();
    app()->call([new FailStuckNodeRunsJob, 'handle']);

    expect($run->fresh()->status)->toBe(RunStatus::Completed);
})->with(['loop', 'subflow']);

it('leaves a delay and a retry their time before counting them as lost', function () {
    Queue::fake();
    $run = ($this->run)(($this->flow)(['wait' => ['delay', ['seconds' => 7200]], 'a' => $this->ok]));
    $run->nodeRuns()->create(['key' => 'wait', 'type' => 'delay', 'input' => []])->forceFill(['status' => NodeRunStatus::Completed, 'output' => ['seconds' => 7200], 'finished_at' => now(), 'pending_advance' => true])->save();
    $run->nodeRuns()->create(['key' => 'a', 'type' => 'transform', 'input' => [], 'max_attempts' => 5, 'retry_delay_seconds' => 1800])->forceFill(['attempt' => 2])->save();
    $pushed = fn (): array => [Queue::pushed(ExecuteNodeJob::class)->count(), Queue::pushed(DispatchNextNodesJob::class)->count()];
    $before = $pushed();

    $this->travel(40)->minutes();
    app()->call([new FailStuckNodeRunsJob, 'handle']);
    expect($pushed())->toBe($before);

    $this->travel(3)->hours();
    app()->call([new FailStuckNodeRunsJob, 'handle']);
    expect($pushed())->toBe([$before[0] + 1, $before[1] + 1]);
});

it('fails a step lost twice before it began, rather than queueing it for ever', function () {
    Queue::fake();
    $run = ($this->run)(($this->flow)(['a' => $this->ok]));
    $step = $run->nodeRuns()->create(['key' => 'a', 'type' => 'transform', 'input' => []]);

    (new ExecuteNodeJob($step->id))->failed(new RuntimeException('Lost'));
    Queue::pushed(ExecuteNodeJob::class)->last()->failed(new RuntimeException('Lost'));

    expect($run->fresh()->status)->toBe(RunStatus::Failed)->and(Queue::pushed(ExecuteNodeJob::class))->toHaveCount(1);
});

it('ends every wait past its time, also when one of them cannot be', function () {
    $workflow = ($this->flow)(['hold' => ['wait', ['timeout_seconds' => 60]]]);
    [$broken, $other] = [($this->run)($workflow), ($this->run)($workflow)];
    Run::whereKey($broken->id)->update(['workflow_version_id' => null]);

    $this->travel(5)->minutes();
    app()->call([new ExpireStaleWaitsJob, 'handle']);

    expect($other->fresh()->status)->toBe(RunStatus::Failed);
});
