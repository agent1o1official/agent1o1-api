<?php

use Agent1o1\Agents\Enums\Channel;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Triggers\TriggerEventStatus;
use App\Jobs\Triggers\FireTriggerEvent;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Triggers\Trigger;
use App\Models\Triggers\TriggerEvent;
use App\Models\User;
use App\Services\Channels\ChannelLimits;
use App\Services\Triggers\TriggerService;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;

beforeEach(function () {
    config([
        'assistant.channels.slack.client_id' => 'slack-client',
        'assistant.channels.slack.client_secret' => 'slack-secret',
        'assistant.channels.slack.signing_secret' => 'signing-secret',
        'app.frontend_url' => 'https://app.example.test',
    ]);

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Ops Bot']);

    $this->install = AssistantSlackInstall::query()->create([
        'slack_team_id' => 'T1', 'team_name' => 'Acme Slack', 'bot_token' => 'xoxb-test',
        'bot_user_id' => 'UBOT', 'workspace_id' => $this->workspace->id, 'installed_by' => $this->owner->id,
        'scopes' => config('assistant.channels.slack.scopes'),
    ]);

    $this->postedTs = 700;

    Http::fake([
        'slack.com/api/users.info*' => Http::response(['ok' => true, 'user' => ['name' => 'owner', 'profile' => ['email' => 'owner@example.test']]]),
        'slack.com/api/chat.postMessage' => fn () => Http::response(['ok' => true, 'ts' => (string) ++$this->postedTs.'.0001']),
        'slack.com/api/chat.update' => Http::response(['ok' => true]),
        'slack.com/api/reactions.add' => Http::response(['ok' => true]),
        'slack.com/api/conversations.list*' => Http::response(['ok' => true, 'channels' => [
            ['id' => 'COPS', 'name' => 'ops', 'is_private' => false, 'is_member' => true],
            ['id' => 'CGEN', 'name' => 'general', 'is_private' => false, 'is_member' => false],
        ]]),
    ]);

    $this->sent = fn (string $method): array => collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), "slack.com/api/{$method}"))
        ->map(fn (array $pair): array => $pair[0]->data())
        ->values()
        ->all();

    $this->fire = function (Trigger $trigger): TriggerEvent {
        $event = $trigger->events()->create([
            'source' => $trigger->type,
            'status' => TriggerEventStatus::Queued,
            'payload' => ['scheduled_at' => now()->toIso8601String()],
            'delivery_id' => 'd-'.fake()->uuid(),
        ]);

        (new FireTriggerEvent($trigger, $event))->handle(app(TriggerService::class));

        return $event->refresh();
    };

    $this->scheduled = fn (array $postTo): Trigger => Trigger::factory()->schedule('0 9 * * 1')->forAgent($this->agent)->create([
        'workspace_id' => $this->workspace->id,
        'created_by' => $this->owner->id,
        'config' => ['cron' => '0 9 * * 1', 'message' => 'Summarise last week\'s runs.', 'post_to' => $postTo],
    ]);
});

it('posts a scheduled agent\'s reply in the Slack channel it was pointed at, starting a thread', function () {
    WorkspaceAgent::fake(['Last week: 42 runs, 2 failed.']);
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->create();

    $event = ($this->fire)(($this->scheduled)(['deployment_id' => $deployment->id, 'place' => 'COPS', 'place_name' => 'ops']));

    expect($event->status)->toBe(TriggerEventStatus::Fired);

    $posts = ($this->sent)('chat.postMessage');
    expect($posts)->toHaveCount(1)
        ->and($posts[0])->toMatchArray(['channel' => 'COPS', 'text' => 'Last week: 42 runs, 2 failed.'])
        ->and($posts[0])->not->toHaveKey('thread_ts');

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->thread_key)->toBe('COPS:701.0001')
        ->and($conversation->context['thread_ts'])->toBe('701.0001')
        ->and($conversation->deployment_id)->toBe($deployment->id)
        ->and($conversation->session->origin)->toBe(Channel::Slack)
        ->and($conversation->session->user_id)->toBe($this->owner->id);
});

it('carries the conversation on when someone replies in the posted thread', function () {
    WorkspaceAgent::fake(['Last week: 42 runs.', 'The two failures were Stripe timeouts.']);
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->create();
    ($this->fire)(($this->scheduled)(['deployment_id' => $deployment->id, 'place' => 'COPS']));

    $body = (string) json_encode(['type' => 'event_callback', 'team_id' => 'T1', 'event_id' => 'Ev9', 'event' => [
        'type' => 'message', 'channel_type' => 'channel', 'user' => 'U1', 'channel' => 'COPS',
        'ts' => '800.1', 'thread_ts' => '701.0001', 'text' => 'which ones failed?',
    ]]);
    $timestamp = time();
    $this->call('POST', '/api/hooks/assistant/slack/events', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SLACK_REQUEST_TIMESTAMP' => (string) $timestamp,
        'HTTP_X_SLACK_SIGNATURE' => 'v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", 'signing-secret'),
    ], $body)->assertOk();

    $session = ChannelConversation::query()->sole()->session;

    expect(AgentSession::query()->count())->toBe(1)
        ->and($session->messages()->where('role', 'user')->oldest('id')->pluck('content')->all())
        ->toBe(['Summarise last week\'s runs.', 'which ones failed?']);
});

it('posts in a channel deployment\'s own channel without one being picked', function () {
    WorkspaceAgent::fake(['Weekly summary.']);
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->inChannel('COPS', 'ops')->create();

    ($this->fire)(($this->scheduled)(['deployment_id' => $deployment->id]));

    expect(($this->sent)('chat.postMessage')[0])->toMatchArray(['channel' => 'COPS', 'text' => 'Weekly summary.']);
});

it('runs in the app only when the deployment is switched off or the channel\'s credits are used up', function (string $why) {
    WorkspaceAgent::fake(['Weekly summary.']);
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->create();

    match ($why) {
        'disabled' => $deployment->forceFill(['enabled' => false])->save(),
        default => app(ChannelLimits::class)->set($this->agent, Channel::Slack, 0),
    };

    $event = ($this->fire)(($this->scheduled)(['deployment_id' => $deployment->id, 'place' => 'COPS']));

    expect($event->status)->toBe(TriggerEventStatus::Fired)
        ->and(($this->sent)('chat.postMessage'))->toBe([])
        ->and(ChannelConversation::query()->count())->toBe(0)
        ->and(AgentSession::query()->sole()->messages()->where('role', 'assistant')->value('content'))->toBe('Weekly summary.');
})->with(['disabled', 'limit reached']);

it('saves where an agent trigger posts, and refuses another agent\'s deployment or a missing channel', function () {
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->create();
    $other = Agent::factory()->forWorkspace($this->workspace)->create();
    $othersDeployment = ChannelDeployment::factory()->on($this->install, $other)->available()->create();

    Passport::actingAs($this->owner);

    $store = fn (array $postTo) => $this->postJson("/api/v1/workspaces/{$this->workspace->id}/triggers", [
        'target_type' => 'agent',
        'target_id' => $this->agent->id,
        'type' => 'schedule',
        'config' => ['cron' => '0 9 * * 1', 'message' => 'Summarise.', 'post_to' => $postTo],
    ]);

    $store(['deployment_id' => $othersDeployment->id, 'place' => 'COPS'])->assertUnprocessable()->assertJsonValidationErrors('config.post_to.deployment_id');
    $store(['deployment_id' => $deployment->id])->assertUnprocessable()->assertJsonValidationErrors('config.post_to.place');

    $store(['deployment_id' => $deployment->id, 'place' => 'COPS', 'place_name' => 'ops'])->assertCreated();

    expect(Trigger::query()->sole()->config['post_to'])->toBe(['deployment_id' => $deployment->id, 'place' => 'COPS', 'place_name' => 'ops']);
});

it('lists the Slack channels a deployment can post in', function () {
    $deployment = ChannelDeployment::factory()->on($this->install, $this->agent)->create();

    Passport::actingAs($this->owner);

    $this->getJson("/api/v1/workspaces/{$this->workspace->id}/agents/{$this->agent->id}/channels/{$deployment->id}/slack-channels")
        ->assertOk()
        ->assertJsonPath('data.channels.0.id', 'CGEN')
        ->assertJsonPath('data.channels.0.is_member', false)
        ->assertJsonPath('data.channels.1.name', 'ops');
});
