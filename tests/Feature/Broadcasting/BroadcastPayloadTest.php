<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use App\Broadcasting\PayloadSize;
use App\Events\Agents\AgentTurnDelta;
use App\Events\Pages\PageActivity;
use App\Events\Runs\RunStateChanged;
use App\Events\Workflows\WorkflowBuilderActivity;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use App\Models\Workflows\WorkflowPage;
use App\Services\Workspaces\WorkspaceService;

it('stamps every kind of event with the envelope version and when it was emitted', function (string $kind) {
    $event = match ($kind) {
        'state' => new RunStateChanged(Run::factory()->create()),
        'stream' => new AgentTurnDelta(AgentSession::factory()->create(), Run::factory()->create(), 'Hello'),
        'signal' => new PageActivity(WorkflowPage::factory()->create(), 'comments', ['thread_id' => 'thread-1']),
    };

    $payload = $event->broadcastWith();

    expect($payload['v'])->toBe(1)
        ->and($payload['emitted_at'])->toBeInt()->toBeGreaterThan(0);
})->with(['state', 'stream', 'signal']);

it('keeps the fields an event already sent', function () {
    $page = WorkflowPage::factory()->create();

    expect((new PageActivity($page, 'comments', ['thread_id' => 'thread-1']))->broadcastWith())
        ->toMatchArray(['thread_id' => 'thread-1', 'v' => 1]);
});

it('cuts a huge run error so the event still fits', function () {
    $run = Run::factory()->create()->forceFill(['status' => RunStatus::Failed, 'error' => str_repeat('Stack frame. ', 4000)]);

    $payload = (new RunStateChanged($run))->broadcastWith();

    expect(PayloadSize::ofPayload($payload))->toBeLessThanOrEqual(PayloadSize::MAX_EVENT_BYTES)
        ->and(mb_strlen($payload['error']))->toBeLessThanOrEqual(RunStateChanged::ERROR_LIMIT + 3)
        ->and($payload['status'])->toBe('failed');
});

it('holds builder activity to size however many bytes its characters take', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $session = WorkflowBuilderSession::factory()->forWorkspace($workspace, $owner)->create();

    $payload = (new WorkflowBuilderActivity($session, 'message-id', 'tool-result', [
        'text' => str_repeat('ह', 10_000),
        'output' => ['rows' => array_fill(0, 200, 'नमस्ते दुनिया')],
    ]))->broadcastWith();

    expect(PayloadSize::ofPayload($payload))->toBeLessThanOrEqual(PayloadSize::MAX_EVENT_BYTES)
        ->and(PayloadSize::of($payload['text']))->toBeLessThanOrEqual(WorkflowBuilderActivity::STRING_LIMIT)
        ->and($payload['text'])->toEndWith(PayloadSize::ELLIPSIS)
        ->and($payload['output'])->toBeString()
        ->and($payload['message_id'])->toBe('message-id');
});

it('numbers a stream event only once it is sequenced', function () {
    $event = new AgentTurnDelta(AgentSession::factory()->create(), Run::factory()->create(), 'Hello');

    expect($event->broadcastWith())->not->toHaveKey('seq');
    expect($event->sequenced(5)->broadcastWith()['seq'])->toBe(5);
});
