<?php

use App\Actions\Workflows\Builder\SendWorkflowBuilderMessageAction;
use App\Ai\Agents\Builder\WorkflowBuilderAgent;
use App\Models\User;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

beforeEach(function () {
    allowWorkflowBuilderModels();

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->session = WorkflowBuilderSession::factory()->forWorkspace($this->workspace, $this->owner)->create(['title' => 'Signup Alerts']);
    $this->sessionUrl = "/api/v1/workspaces/{$this->workspace->id}/workflow-builder-sessions/{$this->session->id}";

    Passport::actingAs($this->owner);
});

it('lets a member catch up on what a reply streamed, from any seq', function () {
    WorkflowBuilderAgent::fake(['Added a notify step.']);
    $reply = app(SendWorkflowBuilderMessageAction::class)->execute($this->session, 'Notify me on signup');

    $all = $this->getJson("{$this->sessionUrl}/messages/{$reply->id}/stream")
        ->assertOk()
        ->assertJsonPath('data.done', true)
        ->assertJsonPath('data.truncated', false)
        ->json('data');

    $events = collect($all['events']);

    expect($events->pluck('seq')->all())->toBe(range(1, $events->count()))
        ->and($all['head'])->toBe($events->count())
        ->and($events->first()['event'])->toBe('builder.status')
        ->and($events->first()['data']['status'])->toBe('processing')
        ->and($events->last()['data']['status'])->toBe('completed')
        ->and($events->where('event', 'builder.delta')->pluck('data.delta')->implode(''))->toBe('Added a notify step.');

    $missed = $this->getJson("{$this->sessionUrl}/messages/{$reply->id}/stream?after_seq=1")->assertOk()->json('data.events');

    expect(array_column($missed, 'seq'))->toBe(range(2, $events->count()));
});

it('refuses a reply stream to someone outside the workspace', function () {
    $message = $this->session->messages()->create(['role' => 'assistant', 'content' => 'Hi']);

    Passport::actingAs(User::factory()->create());

    $this->getJson("{$this->sessionUrl}/messages/{$message->id}/stream")->assertForbidden();
});

it('404s a reply stream asked for through another session or workspace', function () {
    $other = WorkflowBuilderSession::factory()->forWorkspace($this->workspace, $this->owner)->create();
    $message = $other->messages()->create(['role' => 'assistant', 'content' => 'Hi']);

    $this->getJson("{$this->sessionUrl}/messages/{$message->id}/stream")->assertNotFound();

    $stranger = User::factory()->create();
    $elsewhere = app(WorkspaceService::class)->create($stranger, ['name' => 'Elsewhere']);
    $foreign = WorkflowBuilderSession::factory()->forWorkspace($elsewhere, $stranger)->create();
    $foreignMessage = $foreign->messages()->create(['role' => 'assistant', 'content' => 'Hi']);

    $this->getJson("/api/v1/workspaces/{$this->workspace->id}/workflow-builder-sessions/{$foreign->id}/messages/{$foreignMessage->id}/stream")
        ->assertNotFound();
});

it('rejects a negative after_seq', function () {
    $message = $this->session->messages()->create(['role' => 'assistant', 'content' => 'Hi']);

    $this->getJson("{$this->sessionUrl}/messages/{$message->id}/stream?after_seq=-1")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('after_seq');
});
