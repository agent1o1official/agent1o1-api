<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\SlackAppConnection;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test', 'assistant.channels.slack.signing_secret' => 'platform-secret']);

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot', 'description' => 'Knows the pipeline.']);
    $this->url = "/api/v1/workspaces/{$this->workspace->id}/agents/{$this->agent->id}/channels/slack-app";

    $this->postedTs = 500;
    Http::fake([
        'slack.com/api/auth.test' => fn ($request) => $request->hasHeader('Authorization', 'Bearer xoxb-bad')
            ? Http::response(['ok' => false, 'error' => 'invalid_auth'])
            : Http::response(['ok' => true, 'team_id' => 'T7', 'team' => 'Acme Slack', 'user_id' => 'USALES']),
        'slack.com/api/users.info*' => Http::response(['ok' => true, 'user' => ['profile' => ['email' => 'owner@example.test']]]),
        'slack.com/api/chat.postMessage' => fn () => Http::response(['ok' => true, 'ts' => (string) ++$this->postedTs.'.1']),
        'slack.com/api/chat.update' => Http::response(['ok' => true]),
        'slack.com/api/reactions.add' => Http::response(['ok' => true]),
        'hooks.slack.com/*' => Http::response('ok'),
    ]);

    $this->signed = function (string $uri, string $body, string $secret, string $contentType = 'application/json', array $form = []) {
        $timestamp = time();

        return $this->call('POST', $uri, $form, [], [], [
            'CONTENT_TYPE' => $contentType,
            'HTTP_X_SLACK_REQUEST_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SLACK_SIGNATURE' => 'v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", $secret),
        ], $body);
    };

    $this->event = fn (SlackAppConnection $app, array $event, string $secret = 'own-app-secret') => ($this->signed)(
        "/api/hooks/slack-apps/{$app->id}/events",
        (string) json_encode(['type' => 'event_callback', 'team_id' => $app->slack_team_id, 'event_id' => 'Ev'.$event['ts'], 'event' => $event]),
        $secret,
    );

    $this->connected = function (): SlackAppConnection {
        $app = SlackAppConnection::factory()->forAgent($this->agent)->create(['slack_team_id' => 'T7', 'bot_user_id' => 'USALES']);
        ChannelDeployment::factory()->on($app, $this->agent)->create();

        return $app;
    };
});

it('starts the agent\'s own app with its webhook URLs and a manifest to create it from', function () {
    Passport::actingAs($this->owner);

    $response = $this->postJson($this->url)->assertCreated();
    $app = SlackAppConnection::query()->sole();

    $response->assertJsonPath('data.slack_app.connected', false)
        ->assertJsonPath('data.slack_app.urls.events', route('hooks.slack-apps.events', $app))
        ->assertJsonPath('data.slack_app.manifest.display_information.name', 'Sales Bot')
        ->assertJsonPath('data.slack_app.manifest.settings.event_subscriptions.request_url', route('hooks.slack-apps.events', $app))
        ->assertJsonPath('data.slack_app.manifest.settings.interactivity.request_url', route('hooks.slack-apps.interactions', $app))
        ->assertJsonPath('data.slack_app.manifest.features.assistant_view.assistant_description', 'Knows the pipeline.');

    expect($response->json('data.slack_app.manifest.oauth_config.scopes.bot'))->toContain('assistant:write', 'links:write', 'canvases:write')
        ->and($response->json('data.slack_app.manifest.settings.event_subscriptions.bot_events'))->toContain('assistant_thread_started', 'assistant_thread_context_changed', 'link_shared', 'function_executed')
        ->and($response->json('data.slack_app.manifest.features.unfurl_domains'))->toBe(['app.example.test'])
        ->and($response->json('data.slack_app.manifest.functions.ask_agent.title'))->toBe('Ask Sales Bot')
        ->and($response->json('data.slack_app.manifest.functions'))->not->toHaveKey('run_workflow')
        ->and($response->json('data.slack_app.manifest.settings.function_runtime'))->toBe('remote');

    // Starting again gives back the same app.
    $this->postJson($this->url)->assertCreated();
    expect(SlackAppConnection::query()->count())->toBe(1);

    // Slack checks the Events URL as soon as the app is created.
    $this->postJson("/api/hooks/slack-apps/{$app->id}/events", ['type' => 'url_verification', 'challenge' => 'abc'])
        ->assertOk()
        ->assertJson(['challenge' => 'abc']);
});

it('connects the app with its token and secret, and makes the agent its default', function () {
    Passport::actingAs($this->owner);
    $this->postJson($this->url)->assertCreated();

    $this->putJson($this->url, ['bot_token' => 'xoxb-123', 'signing_secret' => str_repeat('a', 32)])
        ->assertOk()
        ->assertJsonPath('data.slack_app.connected', true)
        ->assertJsonPath('data.slack_app.team_name', 'Acme Slack');

    $app = SlackAppConnection::query()->sole();
    expect($app->slack_team_id)->toBe('T7')
        ->and($app->bot_user_id)->toBe('USALES')
        ->and($app->slackBotToken())->toBe('xoxb-123')
        ->and(ChannelDeployment::query()->sole())->connection_id->toBe($app->id)->scope->toBe(DeploymentScope::Default);
});

it('refuses a token Slack doesn\'t accept, and malformed credentials', function () {
    Passport::actingAs($this->owner);
    $this->postJson($this->url)->assertCreated();

    $this->putJson($this->url, ['bot_token' => 'xoxb-bad', 'signing_secret' => str_repeat('a', 32)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bot_token']);
    $this->putJson($this->url, ['bot_token' => 'xoxp-user', 'signing_secret' => 'nope'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bot_token', 'signing_secret']);

    expect(SlackAppConnection::query()->sole()->isConnected())->toBeFalse();
});

it('only lets agent managers set the app up', function () {
    $member = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $member->id, 'role' => Role::Member, 'joined_at' => now()]);
    Passport::actingAs($member);

    $this->getJson($this->url)->assertOk()->assertJsonPath('data.slack_app', null);
    $this->postJson($this->url)->assertForbidden();
});

it('answers every DM to the app, with no agent named', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    $app = ($this->connected)();

    ($this->event)($app, ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D9', 'ts' => '10.1', 'text' => 'how is the pipeline?'])->assertOk();

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->connection_id)->toBe($app->id)
        ->and($conversation->session->agent_id)->toBe($this->agent->id)
        ->and($conversation->session->messages()->first()->content)->toBe('how is the pipeline?');

    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'chat.update')
        && $request->hasHeader('Authorization', 'Bearer xoxb-own-app')
        && $request['text'] === 'Pipeline is $1.2M.');
});

it('answers mentions of the app in channels', function () {
    WorkspaceAgent::fake(['Hello.']);
    $app = ($this->connected)();

    ($this->event)($app, ['type' => 'app_mention', 'user' => 'U1', 'channel' => 'C5', 'ts' => '20.1', 'text' => '<@USALES> hi'])->assertOk();

    expect(ChannelConversation::query()->sole()->session->messages()->first()->content)->toBe('hi');
});

it('rejects requests signed with another app\'s secret, and events before the app is connected', function () {
    $app = ($this->connected)();
    $pending = SlackAppConnection::factory()->pending()->create();

    ($this->event)($app, ['type' => 'app_mention', 'user' => 'U1', 'channel' => 'C5', 'ts' => '20.1', 'text' => 'hi'], 'platform-secret')->assertUnauthorized();
    ($this->signed)("/api/hooks/slack-apps/{$pending->id}/events", '{"type":"event_callback"}', '')->assertUnauthorized();

    expect(ChannelConversation::query()->count())->toBe(0);
});

it('takes answers from the app\'s own buttons', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    $app = ($this->connected)();

    ($this->event)($app, ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D9', 'ts' => '10.1', 'text' => 'numbers please'])->assertOk();

    $button = collect(Http::recorded())
        ->map(fn ($pair) => $pair[0])
        ->filter(fn ($request): bool => str_contains($request->url(), 'chat.update'))
        ->flatMap(fn ($request): array => $request['blocks'] ?? [])
        ->where('type', 'actions')
        ->flatMap(fn (array $block): array => $block['elements'])
        ->first();

    $payload = (string) json_encode([
        'type' => 'block_actions', 'team' => ['id' => 'T7'], 'user' => ['id' => 'U1'],
        'response_url' => 'https://hooks.slack.com/actions/T7/1/x', 'actions' => [['value' => $button['value']]],
    ]);

    ($this->signed)("/api/hooks/slack-apps/{$app->id}/interactions", http_build_query(['payload' => $payload]), 'own-app-secret', 'application/x-www-form-urlencoded', ['payload' => $payload])
        ->assertOk();

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending);
});

it('disconnects the app, keeping its conversations', function () {
    WorkspaceAgent::fake(['Hello.']);
    $app = ($this->connected)();
    ($this->event)($app, ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D9', 'ts' => '10.1', 'text' => 'hi']);
    Passport::actingAs($this->owner);

    $this->deleteJson($this->url)->assertNoContent();

    expect(SlackAppConnection::query()->count())->toBe(0)
        ->and(ChannelDeployment::query()->count())->toBe(0)
        ->and(ChannelConversation::query()->sole()->session()->exists())->toBeTrue();
});

it('shows in Slack\'s Agents panel: prompts when a chat opens, then a status and a title once', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.', 'EMEA leads.']);
    Http::fake([
        'slack.com/api/assistant.threads.*' => Http::response(['ok' => true]),
        'slack.com/api/conversations.replies*' => Http::response(['ok' => true, 'messages' => []]),
    ]);
    $app = ($this->connected)();
    $sent = fn (string $method): array => collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), "slack.com/api/{$method}"))
        ->map(fn (array $pair): array => $pair[0]->data())
        ->values()
        ->all();

    ($this->event)($app, ['type' => 'assistant_thread_started', 'assistant_thread' => ['user_id' => 'U1', 'channel_id' => 'D9', 'thread_ts' => '30.1'], 'ts' => '30.2'])->assertOk();

    expect($sent('assistant.threads.setSuggestedPrompts')[0])->toMatchArray([
        'channel_id' => 'D9', 'thread_ts' => '30.1', 'prompts' => [['title' => 'What can you do?', 'message' => 'What can you help me with?']],
    ]);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'assistant.threads.setSuggestedPrompts') && $request->hasHeader('Authorization', 'Bearer xoxb-own-app'));

    $dm = fn (string $ts, string $text): array => ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D9', 'ts' => $ts, 'thread_ts' => '30.1', 'text' => $text];
    ($this->event)($app, $dm('31.1', 'how is the pipeline?'))->assertOk();
    ($this->event)($app, $dm('32.1', 'and by region?'))->assertOk();

    expect($sent('assistant.threads.setStatus'))->toHaveCount(2)
        ->and($sent('assistant.threads.setTitle'))->toHaveCount(1)
        ->and($sent('assistant.threads.setTitle')[0]['title'])->toBe('how is the pipeline?')
        ->and($sent('reactions.add'))->toBe([])
        ->and(ChannelConversation::query()->sole()->thread_key)->toBe('D9:30.1');
});

it('answers in a thread even when Slack cannot be reached for its earlier messages', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    Http::fake([
        'slack.com/api/assistant.threads.*' => Http::response(['ok' => true]),
        'slack.com/api/conversations.replies*' => fn () => throw new ConnectionException('Connection refused'),
    ]);
    $app = ($this->connected)();

    ($this->event)($app, ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D9', 'ts' => '31.1', 'thread_ts' => '30.1', 'text' => 'how is the pipeline?'])->assertOk();

    expect(ChannelConversation::query()->sole()->thread_key)->toBe('D9:30.1');
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'chat.update') && $request['text'] === 'Pipeline is $1.2M.');
});

it('ignores Agents panel events from another Slack workspace', function () {
    Http::fake(['slack.com/api/assistant.threads.*' => Http::response(['ok' => true])]);
    $app = ($this->connected)();

    ($this->signed)(
        "/api/hooks/slack-apps/{$app->id}/events",
        (string) json_encode(['type' => 'event_callback', 'team_id' => 'T-OTHER', 'event_id' => 'Ev1', 'event' => ['type' => 'assistant_thread_started', 'assistant_thread' => ['channel_id' => 'D9', 'thread_ts' => '30.1']]]),
        'own-app-secret',
    )->assertOk();

    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'assistant.threads'));
});
