<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\Channel;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\DiscordGuild;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Passport\Passport;

beforeEach(function () {
    $keys = sodium_crypto_sign_keypair();
    $this->secretKey = sodium_crypto_sign_secretkey($keys);

    config([
        'app.frontend_url' => 'https://app.example.test',
        'channels.discord.application_id' => 'app-1',
        'channels.discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys)),
        'channels.discord.bot_token' => 'discord-bot-token',
        'channels.discord.client_secret' => 'discord-secret',
    ]);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);
    $this->guild = DiscordGuild::factory()->forWorkspace($this->workspace)->create(['guild_id' => '900']);

    Http::fake([
        'discord.com/api/v10/webhooks/*' => Http::response(['id' => 'M1']),
        'discord.com/api/v10/channels/*/threads' => Http::response(['id' => 'TH1']),
        'discord.com/api/v10/channels/*/messages' => Http::response(['id' => 'M2']),
        'cdn.discordapp.com/*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        'discord.com/api/v10/oauth2/token' => Http::response(['access_token' => 'x', 'guild' => ['id' => '901', 'name' => 'New Server']]),
    ]);

    $this->interact = function (array $payload, bool $signed = true) {
        $body = (string) json_encode($payload);
        $timestamp = (string) time();
        $signature = bin2hex(sodium_crypto_sign_detached($timestamp.$body, $this->secretKey));

        return $this->call('POST', '/api/hooks/channels/discord', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE_ED25519' => $signed ? $signature : str_repeat('0', 128),
            'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        ], $body);
    };

    $this->ask = fn (string $message, array $channel = ['id' => 'C1', 'type' => 0], string $id = 'i1', array $extra = []): array => [
        'type' => 2, 'id' => $id, 'token' => "token-{$id}", 'guild_id' => '900',
        'channel_id' => $channel['id'], 'channel' => $channel,
        'member' => ['user' => ['id' => 'D1', 'username' => 'owner']],
        'data' => ['name' => 'ask', 'options' => [['name' => 'message', 'type' => 3, 'value' => $message], ...$extra]],
    ];

    $this->link = fn () => ChannelIdentity::query()->create([
        'channel' => Channel::Discord, 'connection_type' => 'discord_guild', 'connection_id' => $this->guild->id,
        'external_user_id' => 'D1', 'user_id' => $this->owner->id, 'linked_at' => now(), 'checked_at' => now(),
    ]);

    $this->deploy = fn () => ChannelDeployment::factory()->on($this->guild, $this->agent)->create(['channel' => Channel::Discord]);
});

it('answers Discord\'s ping and rejects unsigned requests', function () {
    ($this->interact)(['type' => 1])->assertOk()->assertExactJson(['type' => 1]);
    ($this->interact)(['type' => 1], signed: false)->assertUnauthorized();
});

it('privately asks someone to link their Discord account before /ask', function () {
    ($this->deploy)();

    $response = ($this->interact)(($this->ask)('hello'))->assertOk()
        ->assertJsonPath('type', 4)
        ->assertJsonPath('data.flags', 64);

    expect($response->json('data.content'))->toContain('https://app.example.test/link-account?token=')
        ->and(ChannelConversation::query()->count())->toBe(0);

    preg_match('#token=(\S+)#', $response->json('data.content'), $match);
    Passport::actingAs($this->owner);
    $this->postJson('/api/v1/channels/account-links', ['token' => urldecode($match[1])])->assertOk();

    expect(ChannelIdentity::query()->sole())->user_id->toBe($this->owner->id)->linked_at->not->toBeNull();
});

it('defers /ask, answers it in the reply, and opens a thread to carry on in', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.', 'Q2 was $0.9M.']);
    ($this->deploy)();
    ($this->link)();

    ($this->interact)(($this->ask)('what is the pipeline?'))->assertOk()->assertExactJson(['type' => 5]);

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->thread_key)->toBe('TH1')
        ->and($conversation->session->user_id)->toBe($this->owner->id)
        ->and($conversation->session->messages()->first()->content)->toBe('what is the pipeline?');

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PATCH'
        && str_ends_with($request->url(), 'webhooks/app-1/token-i1/messages/@original')
        && $request['content'] === '_Working on it…_');
    Http::assertSent(fn (HttpRequest $request): bool => str_ends_with($request->url(), 'channels/C1/messages/M1/threads')
        && $request['name'] === 'what is the pipeline?'
        && $request->hasHeader('Authorization', 'Bot discord-bot-token'));
    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PATCH'
        && str_ends_with($request->url(), 'webhooks/app-1/token-i1/messages/M1')
        && $request['content'] === 'Pipeline is $1.2M.');

    // /ask in the thread carries the same conversation on.
    ($this->interact)(($this->ask)('and Q2?', ['id' => 'TH1', 'type' => 11, 'parent_id' => 'C1'], 'i2'))->assertExactJson(['type' => 5]);

    expect(ChannelConversation::query()->count())->toBe(1)
        ->and($conversation->session->messages()->where('role', 'user')->count())->toBe(2);
});

it('asks a named agent with the agent option', function () {
    WorkspaceAgent::fake(['Hi.']);
    $support = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    ($this->deploy)();
    ChannelDeployment::factory()->on($this->guild, $support)->available()->create(['channel' => Channel::Discord]);
    ($this->link)();

    ($this->interact)(($this->ask)('reset my password', extra: [['name' => 'agent', 'type' => 3, 'value' => 'Support']]))->assertExactJson(['type' => 5]);

    $session = ChannelConversation::query()->sole()->session;
    expect($session->agent_id)->toBe($support->id)
        ->and($session->messages()->first()->content)->toBe('reset my password');
});

it('takes a question\'s answer from its button', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    ($this->deploy)();
    ($this->link)();

    ($this->interact)(($this->ask)('numbers please'));

    $card = collect(Http::recorded())->map(fn (array $pair): HttpRequest => $pair[0])
        ->first(fn (HttpRequest $request): bool => ($request['components'] ?? []) !== []);
    $button = $card['components'][0]['components'][0];
    expect($button['label'])->toBe('EMEA')->and(strlen($button['custom_id']))->toBeLessThanOrEqual(100);

    ($this->interact)([
        'type' => 3, 'id' => 'i3', 'token' => 'token-i3', 'guild_id' => '900', 'channel_id' => 'TH1',
        'member' => ['user' => ['id' => 'D1']], 'message' => ['content' => '*Which region?*'],
        'data' => ['custom_id' => $button['custom_id'], 'component_type' => 2],
    ])->assertOk()->assertJsonPath('type', 7)->assertJsonPath('data.components', []);

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending);
});

it('sets a channel\'s agent with /agents use, and suggests agents as you type', function () {
    ($this->deploy)();
    ($this->link)();

    ($this->interact)([
        'type' => 4, 'id' => 'i4', 'token' => 't', 'guild_id' => '900', 'channel_id' => 'C1', 'member' => ['user' => ['id' => 'D1']],
        'data' => ['name' => 'ask', 'options' => [['name' => 'agent', 'type' => 3, 'value' => 'sal', 'focused' => true]]],
    ])->assertOk()->assertJsonPath('data.choices.0.name', 'Sales Bot');

    ($this->interact)([
        'type' => 2, 'id' => 'i5', 'token' => 't', 'guild_id' => '900', 'channel_id' => 'C2', 'channel' => ['id' => 'C2', 'type' => 0, 'name' => 'support'],
        'member' => ['user' => ['id' => 'D1']],
        'data' => ['name' => 'agents', 'options' => [['name' => 'use', 'type' => 1, 'options' => [['name' => 'agent', 'type' => 3, 'value' => 'Sales Bot']]]]],
    ])->assertOk()->assertJsonPath('data.flags', 64);

    expect(ChannelDeployment::query()->where('scope', DeploymentScope::Channel)->sole())
        ->external_ref->toBe('C2')
        ->external_name->toBe('support');
});

it('tells a server that isn\'t connected how to connect', function () {
    ($this->interact)([...($this->ask)('hi'), 'guild_id' => '999'])
        ->assertOk()
        ->assertJsonPath('data.flags', 64)
        ->assertJsonPath('data.content', fn (string $text): bool => str_contains($text, 'isn\'t connected yet'));
});

it('links a server added with "Add to Discord", unless another workspace has it', function () {
    $state = fn () => urlencode(Crypt::encrypt(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'expires' => time() + 600, 'return_to' => '/ws/agents/a1/edit']));

    $this->get('/api/hooks/channels/discord/oauth?code=abc&guild_id=901&state='.$state())
        ->assertRedirect('https://app.example.test/ws/agents/a1/edit?discord=connected');

    expect(DiscordGuild::query()->where('guild_id', '901')->sole()->workspace_id)->toBe($this->workspace->id);

    $other = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Other']);
    DiscordGuild::query()->where('guild_id', '901')->update(['workspace_id' => $other->id]);

    $this->get('/api/hooks/channels/discord/oauth?code=abc&state='.$state())
        ->assertRedirect('https://app.example.test/ws/agents/a1/edit?discord=taken');
});

it('hands the file attached to /ask to the agent', function () {
    Storage::fake();
    WorkspaceAgent::fake(['A chart.']);
    ($this->deploy)();
    ($this->link)();

    $payload = ($this->ask)('what is this?', extra: [['name' => 'file', 'type' => 11, 'value' => 'A1']]);
    $payload['data']['resolved'] = ['attachments' => ['A1' => ['id' => 'A1', 'filename' => 'chart.png', 'content_type' => 'image/png', 'size' => 70, 'url' => 'https://cdn.discordapp.com/attachments/1/2/chart.png?ex=1']]];

    ($this->interact)($payload)->assertOk();

    $message = ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->sole();

    expect($message->content)->toBe('what is this?')
        ->and($message->attachments()->sole())->filename->toBe('chart.png')->mime_type->toBe('image/png');
});
