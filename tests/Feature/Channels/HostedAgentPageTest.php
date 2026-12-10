<?php

use Agent1o1\Agents\ConversationSearch;
use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use Agent1o1\Agents\ToolRegistry;
use Agent1o1\Agents\Tools\History\ReadPastConversationTool;
use Agent1o1\Agents\Tools\History\SearchPastConversationsTool;
use Agent1o1\Agents\Tools\Memory\ForgetTool;
use Agent1o1\Agents\Tools\Memory\RememberTool;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test']);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Help Desk', 'description' => 'Answers product questions.']);

    $this->page = fn (array $settings = []): ChannelDeployment => ChannelDeployment::factory()->hosted($this->agent, 'acme-help', $settings)->create();

    $this->start = fn (array $headers = [], array $body = []) => $this->postJson('/api/v1/a/acme-help/conversations', $body, $headers);

    $this->visit = function (array $headers = []): array {
        $response = ($this->start)($headers)->assertCreated();

        return [$response->json('data.conversation_id'), ['X-Visitor-Token' => $response->json('data.visitor_token'), ...$headers]];
    };
});

it('shows the page to anyone with the link', function () {
    ($this->page)(['greeting' => 'Hi! Ask me anything about Acme.']);

    $this->getJson('/api/v1/a/acme-help')
        ->assertOk()
        ->assertJsonPath('data.page.title', 'Help Desk')
        ->assertJsonPath('data.page.description', 'Answers product questions.')
        ->assertJsonPath('data.page.greeting', 'Hi! Ask me anything about Acme.')
        ->assertJsonPath('data.page.needs_password', false)
        ->assertJsonPath('data.page.branding.show', true);
});

it('has no page for an unknown link or a page that is switched off', function () {
    $this->getJson('/api/v1/a/acme-help')->assertNotFound();

    ($this->page)()->update(['enabled' => false]);

    $this->getJson('/api/v1/a/acme-help')->assertNotFound();
    ($this->start)()->assertNotFound();
});

it('answers a visitor in a read-only conversation the team can see', function () {
    WorkspaceAgent::fake(['We ship worldwide.']);
    ($this->page)();

    [$id, $headers] = ($this->visit)();

    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'Do you ship to Canada?'], $headers)
        ->assertAccepted();

    $this->getJson("/api/v1/a/acme-help/conversations/{$id}", $headers)
        ->assertOk()
        ->assertJsonPath('data.status', 'idle')
        ->assertJsonPath('data.messages.0.role', 'user')
        ->assertJsonPath('data.messages.0.content', 'Do you ship to Canada?')
        ->assertJsonPath('data.messages.1.role', 'assistant')
        ->assertJsonPath('data.messages.1.content', 'We ship worldwide.');

    $session = ChannelConversation::query()->sole()->session;
    expect($session->origin)->toBe(Channel::Hosted)
        ->and($session->autonomy_mode)->toBe(AutonomyMode::ReadOnly)
        ->and($session->user_id)->toBeNull()
        ->and($session->agent_id)->toBe($this->agent->id);
});

it('lets the team approve actions visitors set off, when the page allows them', function () {
    ($this->page)(['allow_actions' => true]);

    ($this->visit)();

    expect(ChannelConversation::query()->sole()->session->autonomy_mode)->toBe(AutonomyMode::Ask);
});

it('keeps each visitor to their own conversation', function () {
    WorkspaceAgent::fake(['Hello.']);
    ($this->page)();

    [$mine, $myHeaders] = ($this->visit)();
    [$theirs] = ($this->visit)();

    $this->getJson("/api/v1/a/acme-help/conversations/{$theirs}", $myHeaders)->assertNotFound();
    $this->postJson("/api/v1/a/acme-help/conversations/{$theirs}/messages", ['message' => 'hi'], $myHeaders)->assertNotFound();
    $this->getJson("/api/v1/a/acme-help/conversations/{$mine}")->assertNotFound();
});

it('asks for the password before anything but the page\'s name', function () {
    ($this->page)(['password_hash' => Hash::make('open sesame')]);

    $this->getJson('/api/v1/a/acme-help')->assertOk()->assertJsonPath('data.page.needs_password', true);
    ($this->start)()->assertForbidden();

    $this->postJson('/api/v1/a/acme-help/unlock', ['password' => 'wrong'])->assertUnprocessable();

    $access = $this->postJson('/api/v1/a/acme-help/unlock', ['password' => 'open sesame'])
        ->assertOk()
        ->json('data.access_token');

    ($this->start)(['X-Page-Access' => $access])->assertCreated();
});

it('stops answering once the page has had its messages for the day', function () {
    WorkspaceAgent::fake(['One.', 'Two.']);
    ($this->page)(['daily_message_limit' => 1]);

    [$id, $headers] = ($this->visit)();

    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'first'], $headers)->assertAccepted();
    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'second'], $headers)
        ->assertStatus(429)
        ->assertJsonPath('message', 'This page has answered all it can for today. Please come back tomorrow.');
});

it('caps how long one conversation runs', function () {
    WorkspaceAgent::fake(['One.']);
    config(['channels.hosted.messages_per_conversation' => 1]);
    ($this->page)();

    [$id, $headers] = ($this->visit)();

    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'first'], $headers)->assertAccepted();
    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'second'], $headers)->assertStatus(429);
});

it('refuses overlong messages', function () {
    ($this->page)();
    [$id, $headers] = ($this->visit)();

    $this->postJson("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => str_repeat('a', 4001)], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);
});

it('needs a passed Turnstile check to start a chat when Turnstile is set up', function () {
    config(['channels.hosted.turnstile_secret' => 'turnstile-secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
    ($this->page)();

    ($this->start)()->assertUnprocessable();
    ($this->start)([], ['turnstile_token' => 'bad'])->assertUnprocessable();
    ($this->start)([], ['turnstile_token' => 'good'])->assertCreated();
});

it('takes files from visitors and shows them back only to the visitor who sent them', function () {
    Storage::fake(config('artifacts.disk'));
    WorkspaceAgent::fake(['Thanks, I have read your notes.']);
    ($this->page)();

    [$id, $headers] = ($this->visit)();

    $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", [
        'message' => 'Here are my notes.',
        'attachments' => [UploadedFile::fake()->createWithContent('notes.txt', 'Order 1042 never arrived.')],
    ], ['Accept' => 'application/json', ...$headers])->assertAccepted();

    $transcript = $this->getJson("/api/v1/a/acme-help/conversations/{$id}", $headers)
        ->assertOk()
        ->assertJsonPath('data.messages.0.attachments.0.name', 'notes.txt')
        ->assertJsonPath('data.messages.0.attachments.0.mime_type', 'text/plain');

    $file = $transcript->json('data.messages.0.attachments.0.id');

    $this->get("/api/v1/a/acme-help/conversations/{$id}/attachments/{$file}", $headers)
        ->assertOk()
        ->assertHeader('Content-Security-Policy', 'sandbox');

    [$theirs, $theirHeaders] = ($this->visit)();
    $this->getJson("/api/v1/a/acme-help/conversations/{$id}/attachments/{$file}", $theirHeaders)->assertNotFound();
    $this->getJson("/api/v1/a/acme-help/conversations/{$theirs}/attachments/{$file}", $theirHeaders)->assertNotFound();
});

it('answers a message of files alone', function () {
    Storage::fake(config('artifacts.disk'));
    WorkspaceAgent::fake(['Got it.']);
    ($this->page)();

    [$id, $headers] = ($this->visit)();

    $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", [
        'attachments' => [UploadedFile::fake()->createWithContent('receipt.txt', 'Total: $42')],
    ], ['Accept' => 'application/json', ...$headers])->assertAccepted();

    $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", [], ['Accept' => 'application/json', ...$headers])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);
});

it('refuses files on a page that does not take them, and files it cannot read', function () {
    Storage::fake(config('artifacts.disk'));
    ($this->page)(['allow_attachments' => false]);

    [$id, $headers] = ($this->visit)();

    $this->getJson('/api/v1/a/acme-help')->assertJsonPath('data.page.attachments.enabled', false);

    $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", [
        'message' => 'See attached.',
        'attachments' => [UploadedFile::fake()->createWithContent('notes.txt', 'hello')],
    ], ['Accept' => 'application/json', ...$headers])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['attachments']);

    ChannelDeployment::query()->sole()->update(['settings' => []]);

    $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", [
        'message' => 'See attached.',
        'attachments' => [UploadedFile::fake()->create('setup.exe', 10, 'application/x-msdownload')],
    ], ['Accept' => 'application/json', ...$headers])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['attachments.0']);
});

it('keeps other visitors\' chats and the workspace\'s memory out of a visitor\'s reach', function () {
    WorkspaceAgent::fake(['Noted.', 'Hello.']);
    ($this->page)();

    [$first, $firstHeaders] = ($this->visit)();
    $this->postJson("/api/v1/a/acme-help/conversations/{$first}/messages", ['message' => 'My order number is 4471.'], $firstHeaders)->assertAccepted();

    [$second, $secondHeaders] = ($this->visit)();
    $this->postJson("/api/v1/a/acme-help/conversations/{$second}/messages", ['message' => 'hi'], $secondHeaders)->assertAccepted();

    $session = ChannelConversation::query()->findOrFail($second)->session;
    $run = $session->runs()->latest('created_at')->firstOrFail();

    $tools = collect(app(ToolRegistry::class)->toolsFor($this->agent, $run, $session))->map(fn (object $tool): string => $tool::class);

    expect($tools)->not->toContain(SearchPastConversationsTool::class)
        ->not->toContain(ReadPastConversationTool::class)
        ->not->toContain(RememberTool::class)
        ->not->toContain(ForgetTool::class)
        ->and(app(ConversationSearch::class)->search($this->agent, null, 'order 4471'))->toBeEmpty()
        ->and(app(ConversationSearch::class)->read($this->agent, null, ChannelConversation::query()->findOrFail($first)->agent_session_id))->toBeNull();
});

it('locks a page again for whoever unlocked it once its password changes', function () {
    $page = ($this->page)(['password_hash' => Hash::make('open sesame'), 'greeting' => 'Staff only.']);

    $access = $this->postJson('/api/v1/a/acme-help/unlock', ['password' => 'open sesame'])->json('data.access_token');

    $this->getJson('/api/v1/a/acme-help')->assertJsonPath('data.page.greeting', null)->assertJsonPath('data.page.description', null);
    $this->getJson('/api/v1/a/acme-help', ['X-Page-Access' => $access])->assertJsonPath('data.page.greeting', 'Staff only.');

    $page->update(['settings' => [...$page->settings, 'password_hash' => Hash::make('new password')]]);

    ($this->start)(['X-Page-Access' => $access])->assertForbidden();
});

it('caps the files one conversation takes', function () {
    Storage::fake(config('artifacts.disk'));
    config(['channels.hosted.attachments.max_per_conversation' => 1]);
    WorkspaceAgent::fake(['Got it.']);
    ($this->page)();

    [$id, $headers] = ($this->visit)();
    $send = fn () => $this->post("/api/v1/a/acme-help/conversations/{$id}/messages", ['message' => 'see this', 'attachments' => [UploadedFile::fake()->createWithContent('notes.txt', 'hello')]], [...$headers, 'Accept' => 'application/json']);

    $send()->assertAccepted();
    $send()->assertTooManyRequests();
});
