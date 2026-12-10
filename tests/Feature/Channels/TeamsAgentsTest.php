<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\TeamsTenant;
use App\Models\User;
use App\Services\Channels\Teams\TeamsConnectCodes;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Passport\Passport;

beforeEach(function () {
    config([
        'app.frontend_url' => 'https://app.example.test',
        'channels.teams.app_id' => 'teams-app-id',
        'channels.teams.app_password' => 'teams-secret',
        'channels.teams.app_name' => 'Acme Agents',
    ]);

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);

    // Bot Framework's signing key and certificate, made for the test.
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'botframework.test'], $key), null, $key, 1);
    openssl_x509_export($cert, $pem);
    $this->signingKey = $key;
    $x5c = trim(str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----', "\n", "\r"], '', $pem));

    $this->memberEmail = 'owner@example.test';
    $this->sentId = 0;

    Http::fake([
        'login.botframework.com/v1/.well-known/openidconfiguration' => Http::response(['jwks_uri' => 'https://login.botframework.com/v1/.well-known/keys']),
        'login.botframework.com/v1/.well-known/keys' => Http::response(['keys' => [['kid' => 'k1', 'kty' => 'RSA', 'x5c' => [$x5c]]]]),
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'bot-token', 'expires_in' => 3600]),
        'smba.test/*/members/*' => fn () => Http::response(['id' => '29:u1', 'name' => 'Owner', 'email' => $this->memberEmail]),
        'smba.test/*' => fn (HttpRequest $request) => Http::response(['id' => 'reply-'.++$this->sentId]),
    ]);

    $this->token = function (array $claims = []): string {
        $encode = fn (array $part): string => rtrim(strtr(base64_encode((string) json_encode($part)), '+/', '-_'), '=');
        $head = $encode(['alg' => 'RS256', 'kid' => 'k1', 'typ' => 'JWT']);
        $body = $encode([
            'iss' => 'https://api.botframework.com', 'aud' => 'teams-app-id', 'serviceurl' => 'https://smba.test/amer/',
            'nbf' => time() - 10, 'exp' => time() + 600, ...$claims,
        ]);
        openssl_sign("{$head}.{$body}", $signature, $this->signingKey, OPENSSL_ALGO_SHA256);

        return "{$head}.{$body}.".rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    };

    $this->activity = fn (array $overrides = []): array => array_replace_recursive([
        'type' => 'message',
        'id' => 'act-1',
        'serviceUrl' => 'https://smba.test/amer/',
        'from' => ['id' => '29:u1', 'aadObjectId' => 'aad-u1', 'name' => 'Owner'],
        'recipient' => ['id' => '28:bot', 'name' => 'Acme Agents'],
        'conversation' => ['id' => '19:sales@thread.tacv2;messageid=act-1', 'conversationType' => 'channel'],
        'channelData' => ['tenant' => ['id' => 'tenant-1'], 'channel' => ['id' => '19:sales@thread.tacv2']],
        'text' => '<at>Acme Agents</at> what is our Q3 pipeline?',
    ], $overrides);

    $this->send = fn (array $activity, ?string $token = null) => $this->postJson('/api/hooks/channels/teams', $activity, [
        'Authorization' => 'Bearer '.($token ?? ($this->token)()),
    ]);

    $this->posted = fn (): array => collect(Http::recorded())
        ->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => str_starts_with($request->url(), 'https://smba.test/') && in_array($request->method(), ['POST', 'PUT'], true) && ($request['type'] ?? null) === 'message')
        ->values()
        ->all();

    $this->tenant = fn (): TeamsTenant => TeamsTenant::factory()->forWorkspace($this->workspace)->create(['tenant_id' => 'tenant-1', 'service_url' => 'https://smba.test/amer/']);
});

it('rejects activities without a valid Bot Framework token', function () {
    ($this->tenant)();

    ($this->send)(($this->activity)(), 'not.a.token')->assertUnauthorized();
    ($this->send)(($this->activity)(), ($this->token)(['aud' => 'another-bot']))->assertUnauthorized();
    ($this->send)(($this->activity)(), ($this->token)(['exp' => time() - 3600]))->assertUnauthorized();
    ($this->send)(($this->activity)(), ($this->token)(['serviceurl' => 'https://evil.test/']))->assertUnauthorized();

    expect(ChannelConversation::query()->count())->toBe(0);
});

it('fetches Microsoft\'s keys for an unknown key id at most once per cooldown', function () {
    ($this->tenant)();
    $encode = fn (array $part): string => rtrim(strtr(base64_encode((string) json_encode($part)), '+/', '-_'), '=');

    foreach (range(1, 5) as $attempt) {
        ($this->send)(($this->activity)(['id' => "act-{$attempt}"]), $encode(['alg' => 'RS256', 'kid' => "made-up-{$attempt}"]).'.'.$encode(['aud' => 'teams-app-id']).'.sig')->assertUnauthorized();
    }

    expect(collect(Http::recorded())->filter(fn (array $pair): bool => str_contains($pair[0]->url(), 'openidconfiguration')))->toHaveCount(1);
});

it('links an organisation with a code from the app, and tells others how', function () {
    ($this->send)(($this->activity)(['text' => '<at>Acme Agents</at> hello']))->assertStatus(202);

    expect(($this->posted)()[0]['text'])->toContain('isn\'t connected yet');

    $code = app(TeamsConnectCodes::class)->issue($this->workspace, $this->owner);
    ($this->send)(($this->activity)(['id' => 'act-2', 'text' => "<at>Acme Agents</at> connect {$code}"]))->assertStatus(202);

    expect(TeamsTenant::query()->sole())->workspace_id->toBe($this->workspace->id)->tenant_id->toBe('tenant-1')
        ->and(collect(($this->posted)())->last()['text'])->toStartWith('Connected.');

    // A code works once.
    TeamsTenant::query()->delete();
    ($this->send)(($this->activity)(['id' => 'act-3', 'text' => "<at>Acme Agents</at> connect {$code}"]));
    expect(TeamsTenant::query()->count())->toBe(0);
});

it('answers a mention in a channel thread, replacing its placeholder', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);

    ($this->send)(($this->activity)())->assertStatus(202);

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->thread_key)->toBe('19:sales@thread.tacv2;messageid=act-1')
        ->and($conversation->session->origin)->toBe(Channel::Teams)
        ->and($conversation->session->user_id)->toBe($this->owner->id)
        ->and($conversation->session->messages()->first()->content)->toBe('what is our Q3 pipeline?');

    $posts = ($this->posted)();
    expect($posts[0]['text'])->toBe('_Working on it…_')
        ->and(end($posts)['text'])->toBe('Pipeline is $1.2M.');

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PUT'
        && preg_match('#/activities/reply-\d+$#', $request->url()) === 1
        && $request->hasHeader('Authorization', 'Bearer bot-token'));
});

it('sends 1:1 chats to the default agent', function () {
    WorkspaceAgent::fake(['Hi.']);
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);

    ($this->send)(($this->activity)(['conversation' => ['id' => 'a:personal-1', 'conversationType' => 'personal'], 'channelData' => ['channel' => null], 'text' => 'hello']))->assertStatus(202);

    expect(ChannelConversation::query()->sole()->session->agent_id)->toBe($this->agent->id);
});

it('offers someone whose email doesn\'t match a link to their account in a 1:1 chat, which then works', function () {
    WorkspaceAgent::fake(['Now I know you.']);
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);
    $this->memberEmail = 'owner@acme-corp.example';
    $personal = ['conversation' => ['id' => 'a:personal-1', 'conversationType' => 'personal'], 'channelData' => ['channel' => null], 'text' => 'hello'];

    ($this->send)(($this->activity)($personal))->assertStatus(202);

    $reply = ($this->posted)()[0]['text'];
    expect($reply)->toContain('Link your account')
        ->and(ChannelConversation::query()->count())->toBe(0);

    preg_match('#link-account\?token=(\S+)#', $reply, $match);
    $token = urldecode($match[1]);

    Passport::actingAs($this->owner);
    $this->getJson('/api/v1/channels/account-links?token='.urlencode($token))
        ->assertOk()
        ->assertJsonPath('data.channel_label', 'Microsoft Teams')
        ->assertJsonPath('data.workspace_name', 'Acme');
    $this->postJson('/api/v1/channels/account-links', ['token' => $token])->assertOk();

    ($this->send)(($this->activity)([...$personal, 'id' => 'act-2']))->assertStatus(202);

    expect(ChannelConversation::query()->sole()->session->user_id)->toBe($this->owner->id);
});

it('never posts an account link in a channel, where someone else could open it', function () {
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);
    $this->memberEmail = 'owner@acme-corp.example';

    ($this->send)(($this->activity)())->assertStatus(202);

    expect(($this->posted)()[0]['text'])->not->toContain('link-account');
});

it('won\'t link an account to someone outside the workspace', function () {
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);
    $this->memberEmail = 'nobody@elsewhere.example';

    ($this->send)(($this->activity)(['conversation' => ['id' => 'a:personal-1', 'conversationType' => 'personal'], 'channelData' => ['channel' => null], 'text' => 'hello']))->assertStatus(202);
    preg_match('#link-account\?token=(\S+)#', ($this->posted)()[0]['text'], $match);

    Passport::actingAs(User::factory()->create());
    $this->postJson('/api/v1/channels/account-links', ['token' => urldecode($match[1])])->assertForbidden();
    $this->postJson('/api/v1/channels/account-links', ['token' => 'forged'])->assertNotFound();
});

it('takes a question\'s answer from its card button', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    $tenant = ($this->tenant)();
    ChannelDeployment::factory()->on($tenant, $this->agent)->create(['channel' => Channel::Teams]);

    ($this->send)(($this->activity)())->assertStatus(202);

    $card = collect(($this->posted)())->first(fn (HttpRequest $request): bool => isset($request['attachments']));
    $submit = collect($card['attachments'][0]['content']['body'])->where('type', 'ActionSet')->flatMap(fn (array $set): array => $set['actions'])->first();
    expect($submit['title'])->toBe('EMEA');

    ($this->send)(($this->activity)(['id' => 'act-2', 'text' => null, 'value' => $submit['data'], 'replyToId' => 'reply-1']))->assertStatus(202);

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending);
});

it('sets a channel\'s agent with a command from someone who manages agents', function () {
    $tenant = ($this->tenant)();

    ($this->send)(($this->activity)(['text' => '<at>Acme Agents</at> use Sales Bot']))->assertStatus(202);

    expect(ChannelDeployment::query()->sole())
        ->scope->toBe(DeploymentScope::Channel)
        ->external_ref->toBe('19:sales@thread.tacv2')
        ->connection_id->toBe($tenant->id)
        ->and(($this->posted)()[0]['text'])->toContain('*Sales Bot* now answers mentions in this channel');
});

it('gives the app package and a connect code to admins', function () {
    Passport::actingAs($this->owner);

    $this->postJson("/api/v1/workspaces/{$this->workspace->id}/channels/teams/code")
        ->assertOk()
        ->assertJsonPath('data.expires_in_minutes', 30);

    $response = $this->get("/api/v1/workspaces/{$this->workspace->id}/channels/teams/package")->assertOk();

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);

    expect($manifest['id'])->toBe('teams-app-id')
        ->and($manifest['bots'][0]['botId'])->toBe('teams-app-id')
        ->and($zip->locateName('color.png'))->not->toBeFalse()
        ->and($zip->locateName('outline.png'))->not->toBeFalse();
});
