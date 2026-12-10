<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Events\RunCompleted;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Billing\CreditTransactionType;
use App\Enums\Channels\Channel;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Billing\CreditTransaction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\TelegramBot;
use App\Models\Runs\Run;
use App\Models\User;
use App\Services\Agents\AgentRunner;
use App\Services\Agents\AgentTurnBroadcaster;
use App\Services\Agents\TurnStops;
use App\Services\Billing\CreditReservations;
use App\Services\Channels\ChannelOutbox;
use App\Services\Channels\ReplyKeys;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);

    $this->sent = 100;
    Http::fake([
        'api.telegram.org/bot*/sendMessage' => fn () => Http::response(['ok' => true, 'result' => ['message_id' => ++$this->sent]]),
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true]),
    ]);

    $this->bot = TelegramBot::factory()->forAgent($this->agent)->create();
    ChannelDeployment::factory()->on($this->bot, $this->agent)->create(['channel' => Channel::Telegram]);
    ChannelIdentity::query()->create([
        'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot', 'connection_id' => $this->bot->id,
        'external_user_id' => '42', 'user_id' => $this->owner->id, 'linked_at' => now(), 'checked_at' => now(),
    ]);

    $this->say = fn (string $text, int $id) => $this->postJson("/api/hooks/channels/telegram/{$this->bot->id}", [
        'update_id' => 9000 + $id,
        'message' => ['message_id' => $id, 'from' => ['id' => 42, 'first_name' => 'Owner', 'is_bot' => false], 'chat' => ['id' => 42, 'type' => 'private'], 'text' => $text],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

    $this->texts = fn (): array => collect(Http::recorded())
        ->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => preg_match('#/(sendMessage|editMessageText)$#', $request->url()) === 1)
        ->map(fn (HttpRequest $request): string => (string) $request->data()['text'])
        ->values()
        ->all();

    // A turn still in progress on the chat's conversation, started from it.
    $this->busy = function (): Run {
        $conversation = ChannelConversation::query()->sole();
        $run = $conversation->session->runs()->create(['workspace_id' => $this->workspace->id, 'trigger_type' => 'manual', 'input' => ['message' => 'long one'], 'triggered_by' => $this->owner->id]);
        $run->forceFill(['status' => RunStatus::Running, 'started_at' => now()])->save();
        app(ChannelOutbox::class)->mark($conversation, ReplyKeys::turn($run->id));

        return $run;
    };
});

it('answers a message sent while it was busy once it has finished', function () {
    WorkspaceAgent::fake(['First.', 'Answer to the queued one.']);
    ($this->say)('hello', 1);
    $running = ($this->busy)();

    ($this->say)('and another thing', 2);

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->queued_messages)->toHaveCount(1)
        ->and(($this->texts)())->toContain("I'll answer this once I've finished the last message. Send <code>!stop</code> to stop that one.");

    $running->forceFill(['status' => RunStatus::Completed, 'finished_at' => now(), 'output' => ['text' => 'Long answer.']])->save();
    event(new RunCompleted($running));

    expect($conversation->fresh()->queued_messages)->toBeNull()
        ->and($conversation->session->messages()->where('role', 'user')->pluck('content')->last())->toBe('and another thing')
        ->and(($this->texts)())->toContain('Long answer.', 'Answer to the queued one.');
});

it('stops the answer in progress with !stop and drops what was queued', function () {
    WorkspaceAgent::fake(['First.']);
    ($this->say)('hello', 1);
    $running = ($this->busy)();
    ($this->say)('queued', 2);

    ($this->say)('!stop', 3);

    expect(app(TurnStops::class)->requested($running->id))->toBeTrue()
        ->and(ChannelConversation::query()->sole()->queued_messages)->toBeNull()
        ->and(($this->texts)())->toContain('Stopping.');
});

it('says so when there is nothing to stop', function () {
    ($this->say)('!stop', 1);

    expect(($this->texts)())->toContain("I'm not answering anything here right now.");
});

it('closes a stopped turn out as cancelled and tells the chat', function () {
    WorkspaceAgent::fake(['First.', 'Never finished.']);
    ($this->say)('hello', 1);
    $session = ChannelConversation::query()->sole()->session;

    $run = app(AgentRunner::class)->beginTurn($session, 'go on');
    app(ChannelOutbox::class)->mark(ChannelConversation::query()->sole(), ReplyKeys::turn($run->id));
    app(TurnStops::class)->request($run);

    app(AgentTurnBroadcaster::class)->broadcast(app(AgentRunner::class)->streamBegun($run));

    $run->refresh();
    $charge = CreditTransaction::query()->where('source_type', CreditTransactionType::AgentStep)->where('source_id', $run->output['message_id'])->sole();

    expect($run)->status->toBe(RunStatus::Cancelled)->error->toBe('Stopped.')
        ->and($session->messages()->where('role', 'assistant')->latest('id')->first()->content)->toBe('_(Stopped before answering.)_')
        ->and($charge->credits)->toBe(app(CreditReservations::class)->agentTurnCredits())
        ->and(app(TurnStops::class)->requested($run->id))->toBeFalse()
        ->and(($this->texts)())->toContain('<i>Stopped.</i>');
});

it('fills in the placeholder as the reply is written, then replaces it with the whole reply', function () {
    config(['channels.streaming.interval_seconds' => 0]);
    $long = str_repeat('The pipeline grew in every region this quarter. ', 8);
    WorkspaceAgent::fake([$long]);

    ($this->say)('how is the pipeline?', 1);

    $edits = collect(Http::recorded())
        ->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => str_ends_with($request->url(), '/editMessageText'))
        ->map(fn (HttpRequest $request): string => (string) $request->data()['text'])
        ->values();

    expect($edits->count())->toBeGreaterThan(1)
        ->and($edits->first())->toEndWith(' …')
        ->and($edits->last())->toBe(trim($long));
});

it('doesn\'t stream when it is switched off', function () {
    config(['channels.streaming.enabled' => false]);
    WorkspaceAgent::fake([str_repeat('A long answer, written slowly. ', 10)]);

    ($this->say)('hello', 1);

    $edits = collect(Http::recorded())->filter(fn (array $pair): bool => str_ends_with($pair[0]->url(), '/editMessageText'));

    expect($edits)->toHaveCount(1);
});

it('doesn\'t queue behind a turn started in the app, which wouldn\'t pick the message up', function () {
    WorkspaceAgent::fake(['First.']);
    ($this->say)('hello', 1);
    $session = ChannelConversation::query()->sole()->session;
    $run = $session->runs()->create(['workspace_id' => $this->workspace->id, 'trigger_type' => 'manual', 'input' => ['message' => 'from the app'], 'triggered_by' => $this->owner->id]);
    $run->forceFill(['status' => RunStatus::Running, 'started_at' => now()])->save();

    ($this->say)('meanwhile', 2);

    expect(ChannelConversation::query()->sole()->queued_messages)->toBeNull()
        ->and(($this->texts)())->toContain("I'm answering a message sent in the app in this conversation. Send this again once I've replied there.");
});

it('leaves a conversation with whoever\'s turn is running until the next person\'s turn starts', function () {
    WorkspaceAgent::fake(['First.', 'For the colleague.']);
    $colleague = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $colleague->id, 'role' => Role::Member, 'joined_at' => now()]);
    ChannelIdentity::query()->create([
        'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot', 'connection_id' => $this->bot->id,
        'external_user_id' => '43', 'user_id' => $colleague->id, 'linked_at' => now(), 'checked_at' => now(),
    ]);

    // A group chat: a reply to the bot's message carries its conversation on.
    $say = fn (int $from, string $text, int $id, array $extra = []) => $this->postJson("/api/hooks/channels/telegram/{$this->bot->id}", [
        'update_id' => 9000 + $id,
        'message' => ['message_id' => $id, 'from' => ['id' => $from, 'first_name' => 'Someone', 'is_bot' => false], 'chat' => ['id' => -500, 'type' => 'group'], 'text' => $text, ...$extra],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

    $say(42, '/ask hello', 1);
    $conversation = ChannelConversation::query()->sole();
    $running = ($this->busy)();

    $say(43, 'and me?', 2, ['reply_to_message' => ['message_id' => 101, 'from' => ['id' => (int) $this->bot->bot_id, 'is_bot' => true]]]);

    expect($conversation->session->fresh()->user_id)->toBe($this->owner->id)
        ->and($conversation->fresh()->queued_messages)->toHaveCount(1);

    $running->forceFill(['status' => RunStatus::Completed, 'finished_at' => now(), 'output' => ['text' => 'Long answer.']])->save();
    event(new RunCompleted($running));

    expect($conversation->session->fresh()->user_id)->toBe($colleague->id)
        ->and($conversation->session->runs()->latest('created_at')->latest('id')->first()->triggered_by)->toBe($colleague->id);
});

it('tells someone whose queued message it can no longer answer, once they lose access', function () {
    WorkspaceAgent::fake(['First.']);
    ($this->say)('hello', 1);
    $running = ($this->busy)();

    ($this->say)('and another thing', 2);

    ChannelIdentity::query()->where('external_user_id', '42')->update(['user_id' => User::factory()->create()->id]);

    $running->forceFill(['status' => RunStatus::Completed, 'finished_at' => now(), 'output' => ['text' => 'Long answer.']])->save();
    event(new RunCompleted($running));

    expect(collect(($this->texts)())->last())->toContain('no longer have access')
        ->and(ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->pluck('content')->all())->not->toContain('and another thing');
});
