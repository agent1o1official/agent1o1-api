<?php

use App\Ai\Agents\Assistant\AssistantAgent;
use App\Enums\Assistant\AssistantTurnStatus;
use App\Models\Artifacts\Artifact;
use App\Models\Assistant\Assistant;
use App\Models\Assistant\AssistantSession;
use App\Models\User;
use App\Services\Assistant\Runtime\AssistantLoop;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

beforeEach(function () {
    Storage::fake('local');

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->assistant = Assistant::factory()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id]);
    $this->session = AssistantSession::factory()->create(['assistant_id' => $this->assistant->id, 'title' => null]);
    $this->url = "/api/v1/workspaces/{$this->workspace->id}/assistant/sessions/{$this->session->id}/messages";
    Passport::actingAs($this->owner);
});

it('stores an attached file on the message and hands it to the model', function () {
    AssistantAgent::fake(['I read it.']);

    $this->post($this->url, [
        'content' => 'Summarise this',
        'attachments' => [UploadedFile::fake()->createWithContent('notes.txt', 'Quarterly numbers')],
    ], ['Accept' => 'application/json'])->assertStatus(202);

    $message = $this->session->messages()->where('role', 'user')->first();
    $artifact = $message->uploads()->first();

    expect($artifact)->not->toBeNull()
        ->and($artifact->filename)->toBe('notes.txt')
        ->and($artifact->assistant_session_id)->toBe($this->session->id)
        ->and(Storage::disk('local')->exists($artifact->path))->toBeTrue();

    AssistantAgent::assertPrompted(fn ($prompt) => $prompt->prompt === 'Summarise this' && count($prompt->attachments) === 1);
});

it('returns the attachments with the message', function () {
    AssistantAgent::fake(['Done.']);

    $this->post($this->url, [
        'content' => 'Look at this',
        'attachments' => [UploadedFile::fake()->createWithContent('a.txt', 'hello')],
    ], ['Accept' => 'application/json'])->assertStatus(202);

    $messages = $this->getJson("/api/v1/workspaces/{$this->workspace->id}/assistant/sessions/{$this->session->id}/messages")
        ->assertSuccessful()
        ->json('data');

    expect($messages[0]['attachments'])->toHaveCount(1)
        ->and($messages[0]['attachments'][0]['filename'])->toBe('a.txt');
});

it('keeps the files of a message that has to wait for the running reply', function () {
    AssistantAgent::fake(['First.', 'Second, with the file.']);
    $this->session->turns()->create([
        'user_message_id' => $this->session->messages()->create(['role' => 'user', 'content' => 'Earlier'])->id,
        'status' => AssistantTurnStatus::Running,
    ]);

    $this->post($this->url, [
        'content' => 'Read this too',
        'attachments' => [UploadedFile::fake()->createWithContent('later.txt', 'queued file')],
    ], ['Accept' => 'application/json'])->assertStatus(202)->assertJsonPath('data.queued', true);

    $queued = $this->session->queuedInputs()->first();
    expect($queued->attachment_ids)->toHaveCount(1);

    $this->session->turns()->update(['status' => AssistantTurnStatus::Completed]);
    $turn = app(AssistantLoop::class)->startNextQueued($this->session);

    expect($turn->userMessage->uploads()->pluck('filename')->all())->toBe(['later.txt']);
});

it('refuses a file type the model cannot read', function () {
    $this->post($this->url, [
        'content' => 'Run this',
        'attachments' => [UploadedFile::fake()->create('tool.exe', 10, 'application/x-msdownload')],
    ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('attachments.0');

    expect(Artifact::query()->count())->toBe(0);
});

it('still sends a message with no files', function () {
    AssistantAgent::fake(['Hi.']);

    $this->postJson($this->url, ['content' => 'Hello'])->assertStatus(202);

    expect($this->session->messages()->where('role', 'user')->first()->uploads()->count())->toBe(0);
});
