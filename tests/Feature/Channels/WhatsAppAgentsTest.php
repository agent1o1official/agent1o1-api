<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\Channel;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Assistant\AssistantPhoneNumber;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\WhatsAppNumber;
use App\Models\User;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\WhatsApp\WhatsAppAdapter;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test']);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);
    $this->url = "/api/v1/workspaces/{$this->workspace->id}/agents/{$this->agent->id}/channels/whatsapp";

    $this->sent = 0;
    $this->windowClosed = false;
    Http::fake([
        'graph.facebook.com/v21.0/*/messages' => fn (HttpRequest $request) => $this->windowClosed && ($request['type'] ?? null) === 'text'
            ? Http::response(['error' => ['code' => 131047, 'message' => 'Re-engagement message']], 400)
            : Http::response(['messages' => [['id' => 'wamid.out-'.++$this->sent]]]),
        'graph.facebook.com/v21.0/media-*' => Http::response(['url' => 'https://lookaside.fbsbx.com/whatsapp/media']),
        'lookaside.fbsbx.com/*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        'graph.facebook.com/v21.0/*' => fn (HttpRequest $request) => $request->hasHeader('Authorization', 'Bearer bad-token')
            ? Http::response(['error' => ['code' => 190, 'message' => 'Invalid OAuth access token']], 401)
            : Http::response(['display_phone_number' => '+1 555-0100', 'verified_name' => 'Acme Sales']),
    ]);

    $this->connected = function (): WhatsAppNumber {
        $number = WhatsAppNumber::factory()->forAgent($this->agent)->create(['phone_number_id' => '105500']);
        ChannelDeployment::factory()->on($number, $this->agent)->create(['channel' => Channel::Whatsapp]);

        return $number;
    };

    $this->verifiedPhone = fn () => AssistantPhoneNumber::query()->create(['user_id' => $this->owner->id, 'phone' => '+15550111', 'verified_at' => now()]);

    $this->deliver = function (WhatsAppNumber $number, array $message, ?string $secret = null) {
        $body = (string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
            'metadata' => ['phone_number_id' => $number->phone_number_id],
            'contacts' => [['wa_id' => '15550111', 'profile' => ['name' => 'Owner']]],
            'messages' => [$message],
        ]]]]]]);

        return $this->call('POST', "/api/hooks/channels/whatsapp/{$number->id}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret ?? 'wa-app-secret'),
        ], $body);
    };

    $this->text = fn (string $body, string $id = 'wamid.in-1'): array => ['from' => '15550111', 'id' => $id, 'type' => 'text', 'text' => ['body' => $body]];

    $this->sends = fn (): array => collect(Http::recorded())
        ->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => str_ends_with($request->url(), '/messages') && ! isset($request['status']))
        ->map(fn (HttpRequest $request): array => $request->data())
        ->values()
        ->all();
});

it('starts a number with its webhook URL and verify token, and answers Meta\'s check', function () {
    Passport::actingAs($this->owner);

    $response = $this->postJson($this->url)->assertCreated();
    $number = WhatsAppNumber::query()->sole();

    $response->assertJsonPath('data.whatsapp.connected', false)
        ->assertJsonPath('data.whatsapp.webhook_url', route('hooks.channels.whatsapp', $number))
        ->assertJsonPath('data.whatsapp.verify_token', $number->verify_token);

    $this->get("/api/hooks/channels/whatsapp/{$number->id}?hub.mode=subscribe&hub.verify_token={$number->verify_token}&hub.challenge=12345")
        ->assertOk()
        ->assertSeeText('12345');
    $this->get("/api/hooks/channels/whatsapp/{$number->id}?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345")
        ->assertForbidden();
});

it('connects the number once Meta accepts its token, and makes the agent its default', function () {
    Passport::actingAs($this->owner);
    $this->postJson($this->url)->assertCreated();

    $this->putJson($this->url, ['phone_number_id' => '105500', 'access_token' => 'bad-token', 'app_secret' => str_repeat('a', 32)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['access_token']);

    $this->putJson($this->url, ['phone_number_id' => '105500', 'access_token' => 'good-token', 'app_secret' => str_repeat('a', 32)])
        ->assertOk()
        ->assertJsonPath('data.whatsapp.connected', true)
        ->assertJsonPath('data.whatsapp.display_phone', '+1 555-0100')
        ->assertJsonPath('data.whatsapp.chat_url', 'https://wa.me/15550100');

    expect(ChannelDeployment::query()->sole())->scope->toBe(DeploymentScope::Default)
        ->and(WhatsAppNumber::query()->sole()->access_token)->toBe('good-token');
});

it('rejects messages not signed with the app secret', function () {
    $number = ($this->connected)();

    ($this->deliver)($number, ($this->text)('hi'), 'wrong-secret')->assertUnauthorized();

    expect(ChannelConversation::query()->count())->toBe(0);
});

it('answers someone by the phone number they verified in the app, one conversation per person', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.', 'Q2 was $0.9M.']);
    $number = ($this->connected)();
    ($this->verifiedPhone)();

    ($this->deliver)($number, ($this->text)('what is the pipeline?'))->assertOk();
    ($this->deliver)($number, ($this->text)('and Q2?', 'wamid.in-2'))->assertOk();

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->session->user_id)->toBe($this->owner->id)
        ->and($conversation->session->origin)->toBe(Channel::Whatsapp)
        ->and($conversation->session->messages()->where('role', 'user')->count())->toBe(2);

    // No placeholder: WhatsApp can't edit, so the reply is the first message out.
    expect(($this->sends)()[0])->toMatchArray(['to' => '15550111', 'type' => 'text'])
        ->and(($this->sends)()[0]['text']['body'])->toBe('Pipeline is $1.2M.');
});

it('offers a link to someone it doesn\'t know yet', function () {
    $number = ($this->connected)();

    ($this->deliver)($number, ($this->text)('hello'))->assertOk();

    expect(($this->sends)()[0]['text']['body'])->toContain('https://app.example.test/link-account?token=')
        ->and(ChannelConversation::query()->count())->toBe(0);
});

it('shows a question\'s options as reply buttons and takes the tapped one as the answer', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    $number = ($this->connected)();
    ($this->verifiedPhone)();

    ($this->deliver)($number, ($this->text)('numbers please'))->assertOk();

    $card = collect(($this->sends)())->firstWhere('type', 'interactive');
    expect($card['interactive']['type'])->toBe('button')
        ->and($card['interactive']['action']['buttons'][0]['reply']['title'])->toBe('EMEA');

    ($this->deliver)($number, [
        'from' => '15550111', 'id' => 'wamid.in-2', 'type' => 'interactive',
        'interactive' => ['type' => 'button_reply', 'button_reply' => ['id' => $card['interactive']['action']['buttons'][0]['reply']['id'], 'title' => 'EMEA']],
    ])->assertOk();

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending);
});

it('starts afresh on "new", and says what it can read', function () {
    WorkspaceAgent::fake(['One.', 'Two.']);
    $number = ($this->connected)();
    ($this->verifiedPhone)();

    ($this->deliver)($number, ($this->text)('first'))->assertOk();
    ($this->deliver)($number, ($this->text)('new', 'wamid.in-2'))->assertOk();
    ($this->deliver)($number, ($this->text)('second', 'wamid.in-3'))->assertOk();
    ($this->deliver)($number, ['from' => '15550111', 'id' => 'wamid.in-4', 'type' => 'audio', 'audio' => ['id' => 'm1']])->assertOk();

    expect(ChannelConversation::query()->count())->toBe(2)
        ->and(collect(($this->sends)())->last()['text']['body'])->toBe('I can read text, images and documents. Send your question as one of those.');
});

it('hands a photo sent to the number to the agent, with its caption', function () {
    Storage::fake();
    WorkspaceAgent::fake(['A cat.']);
    $number = ($this->connected)();
    ($this->verifiedPhone)();

    ($this->deliver)($number, ['from' => '15550111', 'id' => 'wamid.in-1', 'type' => 'image', 'image' => ['id' => 'media-7', 'mime_type' => 'image/png', 'caption' => 'what is this?']])->assertOk();

    $message = ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->sole();

    expect($message->content)->toBe('what is this?')
        ->and($message->attachments()->sole()->mime_type)->toBe('image/png');
});

it('sends a reply as the number\'s template once the 24-hour window has closed', function () {
    $this->windowClosed = true;
    $number = ($this->connected)();
    $number->forceFill(['template_name' => 'agent_reply', 'template_language' => 'en_US'])->save();
    $conversation = ChannelConversation::factory()->create([
        'channel' => Channel::Whatsapp, 'connection_type' => 'whatsapp_number', 'connection_id' => $number->id,
        'workspace_id' => $this->workspace->id, 'context' => ['to' => '15550111'], 'last_inbound_at' => now()->subHours(2),
    ]);

    app(WhatsAppAdapter::class)->post($conversation, ChannelReply::text("Here you go:\n\nThe report is ready."));

    $template = collect(Http::recorded())->map(fn (array $pair): array => $pair[0]->data())->firstWhere('type', 'template');

    expect($template['template']['name'])->toBe('agent_reply')
        ->and($template['template']['language']['code'])->toBe('en_US')
        ->and($template['template']['components'][0]['parameters'][0]['text'])->toBe('Here you go: The report is ready.');
});

it('sets the reply template', function () {
    Passport::actingAs($this->owner);
    ($this->connected)();

    $this->putJson("{$this->url}/template", ['template_name' => 'agent_reply', 'template_language' => 'en_US'])
        ->assertOk()
        ->assertJsonPath('data.whatsapp.template_name', 'agent_reply');

    $this->putJson("{$this->url}/template", ['template_name' => 'Not A Name'])->assertUnprocessable();
});
