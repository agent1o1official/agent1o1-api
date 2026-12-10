<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\AutonomyMode;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Toolbox\Http\Safety\SsrfGuard;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Workspaces\Role;
use App\Jobs\Assistant\HandleSlackMessageJob;
use App\Jobs\Channels\HandleSlackAgentEventJob;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Agents\AgentSession;
use App\Models\Agents\WorkspaceAgentPolicy;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\User;
use App\Services\Agents\AgentRunner;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Slack\SlackEvents;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Responses\Data\ToolCall;

beforeEach(function () {
    config([
        'assistant.channels.slack.client_id' => 'slack-client',
        'assistant.channels.slack.client_secret' => 'slack-secret',
        'assistant.channels.slack.signing_secret' => 'signing-secret',
        'app.frontend_url' => 'https://app.example.test',
    ]);

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);

    $this->install = AssistantSlackInstall::query()->create([
        'slack_team_id' => 'T1', 'team_name' => 'Acme Slack', 'bot_token' => 'xoxb-test',
        'bot_user_id' => 'UBOT', 'workspace_id' => $this->workspace->id, 'installed_by' => $this->owner->id,
        'scopes' => config('assistant.channels.slack.scopes'),
    ]);

    $this->slackEmail = 'owner@example.test';
    $this->postedTs = 500;

    Http::fake([
        'slack.com/api/users.info*' => fn () => Http::response(['ok' => true, 'user' => ['name' => 'owner', 'profile' => ['email' => $this->slackEmail, 'display_name' => 'Owner']]]),
        'slack.com/api/chat.postMessage' => fn () => Http::response(['ok' => true, 'ts' => (string) ++$this->postedTs.'.0001']),
        'slack.com/api/chat.update' => Http::response(['ok' => true]),
        'slack.com/api/reactions.add' => Http::response(['ok' => true]),
        'slack.com/api/conversations.replies*' => Http::response(['ok' => true, 'messages' => [
            ['user' => 'U2', 'text' => 'Did anyone check the Acme renewal?', 'ts' => '99.1'],
        ]]),
        'files.slack.com/*' => Http::response("%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n", 200, ['Content-Type' => 'application/pdf']),
        'hooks.slack.com/*' => Http::response('ok'),
        'hooks.acme.test/*' => Http::response(['ok' => true]),
    ]);

    $this->deploy = fn (Agent $agent, string $scope = 'default', ?string $channel = null): ChannelDeployment => match ($scope) {
        'channel' => ChannelDeployment::factory()->on($this->install, $agent)->inChannel($channel)->create(),
        'available' => ChannelDeployment::factory()->on($this->install, $agent)->available()->create(),
        default => ChannelDeployment::factory()->on($this->install, $agent)->create(),
    };

    $this->signed = function (string $uri, string $body, string $contentType = 'application/json', array $form = []) {
        $timestamp = time();
        $signature = 'v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", 'signing-secret');

        return $this->call('POST', $uri, $form, [], [], [
            'CONTENT_TYPE' => $contentType,
            'HTTP_X_SLACK_REQUEST_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SLACK_SIGNATURE' => $signature,
        ], $body);
    };

    $this->event = function (array $event, string $eventId = 'Ev1') {
        return ($this->signed)('/api/hooks/assistant/slack/events', (string) json_encode([
            'type' => 'event_callback', 'team_id' => 'T1', 'event_id' => $eventId, 'event' => $event,
        ]));
    };

    $this->mention = fn (string $text, string $channel = 'C1', string $ts = '100.1', array $extra = []): array => [
        'type' => 'app_mention', 'user' => 'U1', 'channel' => $channel, 'ts' => $ts, 'text' => "<@UBOT> {$text}", ...$extra,
    ];

    $this->click = function (string $value, string $userId = 'U1') {
        $payload = json_encode([
            'type' => 'block_actions',
            'team' => ['id' => 'T1'],
            'user' => ['id' => $userId],
            'response_url' => 'https://hooks.slack.com/actions/T1/1/abc',
            'message' => ['blocks' => [['type' => 'section', 'text' => ['type' => 'mrkdwn', 'text' => 'Card']], ['type' => 'actions', 'elements' => []]]],
            'actions' => [['value' => $value]],
        ]);

        return ($this->signed)('/api/hooks/assistant/slack/interactions', http_build_query(['payload' => $payload]), 'application/x-www-form-urlencoded', ['payload' => $payload]);
    };

    $this->sent = fn (string $method): array => collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), "slack.com/api/{$method}"))
        ->map(fn (array $pair): array => $pair[0]->data())
        ->values()
        ->all();

    $this->buttonValues = fn (string $prefix): array => collect([...($this->sent)('chat.postMessage'), ...($this->sent)('chat.update')])
        ->flatMap(fn (array $data): array => $data['blocks'] ?? [])
        ->filter(fn (array $block): bool => ($block['type'] ?? null) === 'actions')
        ->flatMap(fn (array $block): array => $block['elements'])
        ->filter(fn (array $element): bool => str_starts_with($element['action_id'], $prefix))
        ->pluck('value')
        ->values()
        ->all();
});

it('answers a mention in a thread of its own, replacing the placeholder with the reply', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    ($this->deploy)($this->agent, 'channel', 'C1');

    ($this->event)(($this->mention)("what's our Q3 pipeline?"))->assertOk();

    $conversation = ChannelConversation::query()->sole();
    $session = $conversation->session;

    expect($conversation->thread_key)->toBe('C1:100.1')
        ->and($session->agent_id)->toBe($this->agent->id)
        ->and($session->origin)->toBe(Channel::Slack)
        ->and($session->user_id)->toBe($this->owner->id)
        ->and($session->messages()->oldest('id')->first()->content)->toBe("what's our Q3 pipeline?");

    $placeholder = ($this->sent)('chat.postMessage')[0];
    expect($placeholder)->toMatchArray(['channel' => 'C1', 'thread_ts' => '100.1', 'text' => ChannelInbox::PLACEHOLDER]);
    expect(($this->sent)('chat.update')[0])->toMatchArray(['channel' => 'C1', 'ts' => '501.0001', 'text' => 'Pipeline is $1.2M.']);
    expect(($this->sent)('reactions.add')[0])->toMatchArray(['channel' => 'C1', 'timestamp' => '100.1', 'name' => 'eyes']);
});

it('continues the thread without a mention, and leaves a mention\'s own message event to the mention', function () {
    WorkspaceAgent::fake(['First answer.', 'Second answer.']);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('first question'), 'Ev1')->assertOk();
    ($this->event)(['type' => 'message', 'channel_type' => 'channel', 'user' => 'U1', 'channel' => 'C1', 'ts' => '100.2', 'thread_ts' => '100.1', 'text' => 'and a follow-up'], 'Ev2')->assertOk();
    ($this->event)(['type' => 'message', 'channel_type' => 'channel', 'user' => 'U1', 'channel' => 'C1', 'ts' => '100.3', 'thread_ts' => '100.1', 'text' => '<@UBOT> mentioned again'], 'Ev3')->assertOk();

    $session = ChannelConversation::query()->sole()->session;

    expect($session->messages()->where('role', 'user')->oldest('id')->pluck('content')->all())->toBe(['first question', 'and a follow-up']);
});

it('answers a turn started in the app only in the app, even on a Slack conversation', function () {
    WorkspaceAgent::fake(['From Slack.', 'From the app.']);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('first question'))->assertOk();
    $slackPosts = count(($this->sent)('chat.postMessage')) + count(($this->sent)('chat.update'));

    app(AgentRunner::class)->run(ChannelConversation::query()->sole()->session, 'asked in the app');

    expect(count(($this->sent)('chat.postMessage')) + count(($this->sent)('chat.update')))->toBe($slackPosts);
});

it('ignores a channel message outside any agent thread', function () {
    ($this->deploy)($this->agent);

    ($this->event)(['type' => 'message', 'channel_type' => 'channel', 'user' => 'U1', 'channel' => 'C1', 'ts' => '200.2', 'thread_ts' => '200.1', 'text' => 'just chatting'])->assertOk();

    expect(ChannelConversation::query()->count())->toBe(0);
    Http::assertNothingSent();
});

it('handles an event Slack retries only once', function () {
    WorkspaceAgent::fake(['Answer.']);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('hello'), 'Ev1')->assertOk();
    ($this->event)(($this->mention)('hello'), 'Ev1')->assertOk();

    expect(AgentSession::query()->count())->toBe(1)
        ->and(AgentSession::query()->sole()->messages()->where('role', 'user')->count())->toBe(1);
});

it('rejects events without Slack\'s signature', function () {
    $this->postJson('/api/hooks/assistant/slack/events', ['type' => 'event_callback', 'team_id' => 'T1', 'event' => ($this->mention)('hi')], [
        'X-Slack-Request-Timestamp' => (string) time(), 'X-Slack-Signature' => 'v0=forged',
    ])->assertUnauthorized();

    $this->postJson('/api/hooks/assistant/slack/interactions', ['payload' => '{}'], [
        'X-Slack-Request-Timestamp' => (string) time(), 'X-Slack-Signature' => 'v0=forged',
    ])->assertUnauthorized();
});

it('picks the agent: named, then the channel\'s, then the default', function () {
    WorkspaceAgent::fake(['One.', 'Two.', 'Three.']);
    $support = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    $research = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Research Bot']);
    ($this->deploy)($this->agent);
    ($this->deploy)($support, 'channel', 'C2');
    ($this->deploy)($research, 'available');

    ($this->event)(($this->mention)('anything', 'C1', '1.1'), 'Ev1');
    ($this->event)(($this->mention)('help me', 'C2', '2.1'), 'Ev2');
    ($this->event)(($this->mention)('ask research bot: find the 10-K', 'C2', '3.1'), 'Ev3');

    $byThread = ChannelConversation::query()->with('session.messages')->get()->keyBy('thread_key');

    expect($byThread['C1:1.1']->session->agent_id)->toBe($this->agent->id)
        ->and($byThread['C2:2.1']->session->agent_id)->toBe($support->id)
        ->and($byThread['C2:3.1']->session->agent_id)->toBe($research->id)
        ->and($byThread['C2:3.1']->session->messages->first()->content)->toBe('find the 10-K');
});

it('keeps "ask" as plain text when it names no deployed agent', function () {
    WorkspaceAgent::fake(['Sure.']);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('ask Sam about the renewal'));

    expect(ChannelConversation::query()->sole()->session->messages()->first()->content)->toBe('ask Sam about the renewal');
});

it('asks which agent should answer when none is set, and starts the turn with the one picked', function () {
    WorkspaceAgent::fake(['Picked answer.']);
    $support = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    ($this->deploy)($this->agent, 'available');
    ($this->deploy)($support, 'available');

    ($this->event)(($this->mention)('who owns Acme?'))->assertOk();

    expect(ChannelConversation::query()->count())->toBe(0);
    $choices = ($this->buttonValues)('agent_pick_');
    expect($choices)->toHaveCount(2);

    // Someone else's click leaves the picker to the person who asked.
    ($this->click)($choices[0], 'U2')->assertOk();
    expect(ChannelConversation::query()->count())->toBe(0)
        ->and(collect(Http::recorded())->contains(fn (array $pair): bool => str_contains($pair[0]->url(), 'hooks.slack.com') && ($pair[0]['replace_original'] ?? false) === true))->toBeFalse();

    // Sorted by name: Sales Bot, then Support.
    ($this->click)($choices[0])->assertOk();

    $session = ChannelConversation::query()->sole()->session;
    expect($session->agent_id)->toBe($this->agent->id)
        ->and($session->messages()->first()->content)->toBe('who owns Acme?');

    // Picking again does nothing more.
    ($this->click)($choices[1])->assertOk();
    expect(ChannelConversation::query()->count())->toBe(1);
});

it('tells the person when no agent is set up for Slack', function () {
    ($this->event)(($this->mention)('hello'))->assertOk();

    expect(($this->sent)('chat.postMessage')[0]['text'])->toContain('No agents are set up to answer here yet');
});

it('keeps a thread with its agent when another one is named in it', function () {
    WorkspaceAgent::fake(['First.']);
    $support = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    ($this->deploy)($this->agent);
    ($this->deploy)($support, 'available');

    ($this->event)(($this->mention)('first'), 'Ev1');
    ($this->event)(($this->mention)('ask Support something else', 'C1', '100.5', ['thread_ts' => '100.1']), 'Ev2');

    expect(collect(($this->sent)('chat.postMessage'))->last()['text'])->toContain('This thread is with *Sales Bot*')
        ->and(ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->count())->toBe(1);
});

it('tells someone who isn\'t a member how to get access', function () {
    $this->slackEmail = 'stranger@example.test';
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('hello'))->assertOk();

    expect(AgentSession::query()->count())->toBe(0)
        ->and(($this->sent)('chat.postMessage')[0]['text'])->toContain("I couldn't match your account to a member of *Acme*");
});

it('refuses a member whose role can\'t chat with agents', function () {
    $viewer = User::factory()->create(['email' => 'viewer@example.test']);
    $this->workspace->members()->create(['user_id' => $viewer->id, 'role' => Role::Viewer, 'joined_at' => now()]);
    $this->slackEmail = 'viewer@example.test';
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('hello'))->assertOk();

    expect(AgentSession::query()->count())->toBe(0)
        ->and(($this->sent)('chat.postMessage')[0]['text'])->toContain("doesn't allow chatting with agents");
});

it('lets agents read the thread they join, as untrusted text', function () {
    WorkspaceAgent::fake(['Checked.']);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('can you check?', 'C1', '99.5', ['thread_ts' => '99.1']))->assertOk();

    $first = ChannelConversation::query()->sole()->session->messages()->first()->content;

    expect($first)->toContain('<untrusted_content source="slack_thread">')
        ->toContain('<@U2>: Did anyone check the Acme renewal?')
        ->toEndWith('can you check?');
});

it('leaves ordinary DMs to the assistant and sends DMs that name an agent to it', function () {
    Queue::fake();
    ($this->deploy)($this->agent);

    $dm = fn (string $text, string $ts): array => ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D1', 'ts' => $ts, 'text' => $text];

    ($this->event)($dm('plan my week', '1.1'), 'Ev1')->assertOk();
    ($this->event)($dm('ask Sales Bot for the pipeline', '1.2'), 'Ev2')->assertOk();

    Queue::assertPushed(HandleSlackMessageJob::class, 1);
    Queue::assertPushed(HandleSlackAgentEventJob::class, fn (HandleSlackAgentEventJob $job): bool => $job->event['ts'] === '1.2');
});

it('hands a DM that names no deployed agent back to the assistant', function () {
    Queue::fake([HandleSlackMessageJob::class]);
    ($this->deploy)($this->agent);

    HandleSlackAgentEventJob::for($this->install, 'Ev1', ['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D1', 'ts' => '1.1', 'text' => 'ask Sam to call me'])
        ->handle(app(SlackEvents::class), app(ChannelInbox::class));

    Queue::assertPushed(HandleSlackMessageJob::class);
    expect(ChannelConversation::query()->count())->toBe(0);
});

it('posts the error in the thread when the turn fails', function () {
    WorkspaceAgent::fake(fn () => throw new RuntimeException('provider down'));
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('hello'))->assertOk();

    expect(($this->sent)('chat.update')[0]['text'])->toStartWith('Something went wrong');
});

it('answers the agent\'s question with the next reply in the thread', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    ($this->deploy)($this->agent);

    ($this->event)(($this->mention)('pull the numbers'), 'Ev1');

    $question = AgentAction::query()->sole();
    expect(($this->sent)('chat.update')[0]['text'])->toContain('*Which region?*')
        ->and(($this->buttonValues)('agent_answer_'))->toHaveCount(2);

    ($this->event)(['type' => 'message', 'channel_type' => 'channel', 'user' => 'U1', 'channel' => 'C1', 'ts' => '100.2', 'thread_ts' => '100.1', 'text' => 'EMEA'], 'Ev2');

    expect($question->fresh()->status)->not->toBe(AgentActionStatus::Pending)
        ->and(collect(($this->sent)('chat.postMessage'))->last()['text'])->toBe('EMEA it is.');
});

describe('approvals', function () {
    beforeEach(function () {
        app()->instance(SsrfGuard::class, new SsrfGuard(fn () => ['203.0.113.10']));

        $this->agent->update(['autonomy_mode' => AutonomyMode::Ask]);
        $this->agent->toolBindings()->create([
            'node_type' => 'call_api',
            'config' => ['url' => 'https://hooks.acme.test/notify', 'method' => 'POST'],
            'exposed_fields' => ['body'],
        ]);
        ($this->deploy)($this->agent);

        WorkspaceAgent::fake([new ToolCall('call-1', 'call_api', ['body' => ['text' => 'hi']]), 'Posted it.']);
    });

    it('links to the app when the workspace doesn\'t allow deciding from chat', function () {
        ($this->event)(($this->mention)('post it'))->assertOk();

        $card = ($this->sent)('chat.update')[0];
        expect($card['text'])->toContain('needs an approval')->toContain('`call_api`')->toContain('Approve or decline in the app: https://app.example.test/')
            ->and($card['blocks'])->toBe([]);
    });

    it('takes a member\'s approval from the button and posts the finished reply', function () {
        WorkspaceAgentPolicy::query()->create(['workspace_id' => $this->workspace->id, 'allow_chat_approvals' => true]);

        ($this->event)(($this->mention)('post it'))->assertOk();

        $approve = collect(($this->sent)('chat.update')[0]['blocks'])
            ->where('type', 'actions')->flatMap(fn (array $block): array => $block['elements'])
            ->firstWhere('action_id', 'agent_action_approve')['value'];

        ($this->click)($approve)->assertOk();

        expect(AgentAction::query()->sole()->status)->toBe(AgentActionStatus::Executed)
            ->and(collect(($this->sent)('chat.postMessage'))->last()['text'])->toBe('Posted it.');

        Http::assertSent(fn (HttpRequest $request): bool => str_starts_with($request->url(), 'https://hooks.slack.com/')
            && $request['replace_original'] === true
            && str_contains($request['text'], 'Approved `call_api`'));
    });

    it('refuses the button to someone who can\'t decide', function () {
        WorkspaceAgentPolicy::query()->create(['workspace_id' => $this->workspace->id, 'allow_chat_approvals' => true]);
        ($this->event)(($this->mention)('post it'))->assertOk();

        $approve = collect(($this->sent)('chat.update')[0]['blocks'])
            ->where('type', 'actions')->flatMap(fn (array $block): array => $block['elements'])
            ->firstWhere('action_id', 'agent_action_approve')['value'];

        $viewer = User::factory()->create(['email' => 'viewer@example.test']);
        $this->workspace->members()->create(['user_id' => $viewer->id, 'role' => Role::Viewer, 'joined_at' => now()]);
        ChannelIdentity::query()->delete();
        $this->slackEmail = 'viewer@example.test';

        ($this->click)($approve)->assertOk();

        expect(AgentAction::query()->sole()->status)->toBe(AgentActionStatus::Pending);
        Http::assertSent(fn (HttpRequest $request): bool => str_starts_with($request->url(), 'https://hooks.slack.com/')
            && ($request['response_type'] ?? null) === 'ephemeral');
    });
});

it('hands files shared with a mention to the agent, fetching only from Slack', function () {
    Storage::fake();
    WorkspaceAgent::fake(['Read it.']);
    ($this->deploy)($this->agent, 'channel', 'C1');

    ($this->event)(($this->mention)('summarise this', extra: ['files' => [
        ['id' => 'F1', 'name' => 'q3.pdf', 'mimetype' => 'application/pdf', 'size' => 80, 'url_private_download' => 'https://files.slack.com/files-pri/T1-F1/download/q3.pdf'],
        ['id' => 'F2', 'name' => 'evil.pdf', 'mimetype' => 'application/pdf', 'size' => 80, 'url_private_download' => 'https://evil.example.test/steal'],
    ]]))->assertOk();

    $message = ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->sole();

    expect($message->attachments()->sole())->filename->toBe('q3.pdf')->mime_type->toBe('application/pdf')
        ->and($message->content)->toContain("couldn't read: evil.pdf")
        ->and(collect(Http::recorded())->contains(fn (array $pair): bool => str_contains($pair[0]->url(), 'evil.example.test')))->toBeFalse()
        ->and(collect(Http::recorded())->first(fn (array $pair): bool => str_contains($pair[0]->url(), 'files.slack.com'))[0]->hasHeader('Authorization', 'Bearer xoxb-test'))->toBeTrue();
});

it('offers the assistant\'s prompts in a chat opened from Slack\'s Agents panel, and shows a status instead of a reaction there', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    Http::fake(['slack.com/api/assistant.threads.*' => Http::response(['ok' => true])]);
    config(['assistant.channels.slack.suggested_prompts' => [['title' => 'Plan my day', 'message' => 'What\'s on my plate today?']]]);
    ($this->deploy)($this->agent);

    ($this->event)(['type' => 'assistant_thread_started', 'assistant_thread' => ['user_id' => 'U1', 'channel_id' => 'D1', 'thread_ts' => '300.1', 'context' => ['channel_id' => 'C1']], 'event_ts' => '300.2'], 'Ev1')->assertOk();

    expect(($this->sent)('assistant.threads.setSuggestedPrompts')[0])->toMatchArray([
        'channel_id' => 'D1', 'thread_ts' => '300.1', 'prompts' => [['title' => 'Plan my day', 'message' => 'What\'s on my plate today?']],
    ]);

    ($this->event)(['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D1', 'ts' => '301.1', 'thread_ts' => '300.1', 'text' => 'ask Sales Bot for the pipeline'], 'Ev2')->assertOk();

    expect(ChannelConversation::query()->sole()->thread_key)->toBe('D1:300.1')
        ->and(($this->sent)('assistant.threads.setStatus')[0])->toMatchArray(['channel_id' => 'D1', 'thread_ts' => '300.1', 'status' => 'is thinking…'])
        ->and(($this->sent)('assistant.threads.setTitle')[0])->toMatchArray(['channel_id' => 'D1', 'thread_ts' => '300.1', 'title' => 'ask Sales Bot for the pipeline'])
        ->and(($this->sent)('reactions.add'))->toBe([]);
});

it('keeps the reaction for DM threads Slack\'s Agents panel didn\'t open', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    ($this->deploy)($this->agent);

    ($this->event)(['type' => 'message', 'channel_type' => 'im', 'user' => 'U1', 'channel' => 'D1', 'ts' => '301.1', 'text' => 'ask Sales Bot for the pipeline'])->assertOk();

    expect(($this->sent)('assistant.threads.setStatus'))->toBe([])
        ->and(($this->sent)('reactions.add')[0])->toMatchArray(['channel' => 'D1', 'timestamp' => '301.1', 'name' => 'eyes']);
});
