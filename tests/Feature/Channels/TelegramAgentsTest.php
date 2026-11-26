<?php

use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Agents\AgentActionStatus;
use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\TelegramBot;
use App\Models\User;
use App\Services\Channels\ChannelAccountLinks;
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
    $this->url = "/api/v1/workspaces/{$this->workspace->id}/agents/{$this->agent->id}/channels/telegram";

    $this->sent = 100;
    Http::fake([
        'api.telegram.org/bot*/getMe' => fn (HttpRequest $request) => str_contains($request->url(), 'bad')
            ? Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)
            : Http::response(['ok' => true, 'result' => ['id' => 777, 'username' => 'acme_sales_bot', 'is_bot' => true]]),
        'api.telegram.org/bot*/sendMessage' => fn () => Http::response(['ok' => true, 'result' => ['message_id' => ++$this->sent]]),
        'api.telegram.org/bot*/getFile' => Http::response(['ok' => true, 'result' => ['file_id' => 'doc-1', 'file_path' => 'documents/notes.txt']]),
        'api.telegram.org/file/*' => Http::response("Q3 targets: EMEA 1.2M, US 2.0M\n"),
        'api.telegram.org/bot*/setWebhook' => fn () => $this->webhookRefused
            ? Http::response(['ok' => false, 'description' => 'Internal Server Error'], 500)
            : Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true]),
    ]);
    $this->webhookRefused = false;

    $this->connected = function (): TelegramBot {
        $bot = TelegramBot::factory()->forAgent($this->agent)->create();
        ChannelDeployment::factory()->on($bot, $this->agent)->create(['channel' => Channel::Telegram]);

        return $bot;
    };

    $this->link = fn (TelegramBot $bot, string $userId = '42') => ChannelIdentity::query()->create([
        'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot', 'connection_id' => $bot->id,
        'external_user_id' => $userId, 'user_id' => $this->owner->id, 'linked_at' => now(), 'checked_at' => now(),
    ]);

    $this->update = fn (TelegramBot $bot, array $update, string $secret = 'tg-secret') => $this->postJson(
        "/api/hooks/channels/telegram/{$bot->id}",
        $update,
        ['X-Telegram-Bot-Api-Secret-Token' => $secret],
    );

    $this->message = fn (string $text, array $chat = ['id' => 42, 'type' => 'private'], int $id = 1, array $extra = []): array => [
        'update_id' => 9000 + $id,
        'message' => ['message_id' => $id, 'from' => ['id' => 42, 'first_name' => 'Owner', 'is_bot' => false], 'chat' => $chat, 'text' => $text, ...$extra],
    ];

    $this->calls = fn (string $method): array => collect(Http::recorded())
        ->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => str_ends_with($request->url(), "/{$method}"))
        ->map(fn (HttpRequest $request): array => $request->data())
        ->values()
        ->all();
});

it('connects a bot with its token, pointing its webhook here with a secret', function () {
    Passport::actingAs($this->owner);

    $this->putJson($this->url, ['bot_token' => '777:'.str_repeat('a', 35)])
        ->assertOk()
        ->assertJsonPath('data.telegram.username', 'acme_sales_bot')
        ->assertJsonPath('data.telegram.url', 'https://t.me/acme_sales_bot');

    $bot = TelegramBot::query()->sole();
    $webhook = ($this->calls)('setWebhook')[0];

    expect($webhook['url'])->toBe(route('hooks.channels.telegram', $bot))
        ->and($webhook['secret_token'])->toBe($bot->webhook_secret)
        ->and(ChannelDeployment::query()->sole())->connection_id->toBe($bot->id)->scope->toBe(DeploymentScope::Default);
});

it('refuses a token Telegram doesn\'t know', function () {
    Passport::actingAs($this->owner);

    $this->putJson($this->url, ['bot_token' => 'not-a-token'])->assertUnprocessable()->assertJsonValidationErrors(['bot_token']);
    $this->putJson($this->url, ['bot_token' => '999:'.str_repeat('b', 30).'bad'])->assertUnprocessable()->assertJsonValidationErrors(['bot_token']);

    expect(TelegramBot::query()->count())->toBe(0);
});

it('keeps a connected bot answering when Telegram refuses the webhook on reconnecting', function () {
    Passport::actingAs($this->owner);
    $bot = ($this->connected)();
    $before = $bot->only(['bot_token', 'webhook_secret']);

    $this->webhookRefused = true;

    $this->putJson($this->url, ['bot_token' => '777:'.str_repeat('c', 35)])->assertUnprocessable()->assertJsonValidationErrors(['bot_token']);

    expect($bot->fresh()->only(['bot_token', 'webhook_secret']))->toBe($before);
});

it('stores nothing when Telegram refuses the webhook of a new bot', function () {
    Passport::actingAs($this->owner);

    $this->webhookRefused = true;

    $this->putJson($this->url, ['bot_token' => '777:'.str_repeat('c', 35)])->assertUnprocessable();

    expect(TelegramBot::query()->count())->toBe(0);
});

it('keeps a link usable after it couldn\'t link an account taken by someone else', function () {
    $bot = ($this->connected)();
    $colleague = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $colleague->id, 'role' => Role::Member, 'joined_at' => now()]);
    $taken = ($this->link)($bot);
    $taken->forceFill(['user_id' => $colleague->id])->save();

    parse_str((string) parse_url(app(ChannelAccountLinks::class)->url(Channel::Telegram, $bot, '42'), PHP_URL_QUERY), $query);
    Passport::actingAs($this->owner);

    $this->postJson('/api/v1/channels/account-links', ['token' => $query['token']])->assertConflict();

    $taken->delete();

    $this->postJson('/api/v1/channels/account-links', ['token' => $query['token']])->assertOk();
    $this->postJson('/api/v1/channels/account-links', ['token' => $query['token']])->assertNotFound();
});

it('rejects updates without the bot\'s secret', function () {
    $bot = ($this->connected)();

    ($this->update)($bot, ($this->message)('hi'), 'wrong')->assertUnauthorized();

    expect(ChannelConversation::query()->count())->toBe(0);
});

it('privately offers a link to someone it doesn\'t know yet', function () {
    $bot = ($this->connected)();

    ($this->update)($bot, ($this->message)('hello'))->assertOk();

    expect(($this->calls)('sendMessage')[0]['text'])->toContain('https://app.example.test/link-account?token=')
        ->and(ChannelConversation::query()->count())->toBe(0);
});

it('never posts that link in a group', function () {
    $bot = ($this->connected)();

    ($this->update)($bot, ($this->message)('@acme_sales_bot hello', ['id' => -100, 'type' => 'group']))->assertOk();

    expect(($this->calls)('sendMessage')[0]['text'])->not->toContain('link-account');
});

it('answers a private chat as one conversation, editing its placeholder into the reply, until /new', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.', 'Q2 was $0.9M.', 'Fresh start.']);
    $bot = ($this->connected)();
    ($this->link)($bot);

    ($this->update)($bot, ($this->message)('what is the pipeline?'))->assertOk();
    ($this->update)($bot, ($this->message)('and Q2?', id: 2))->assertOk();

    $conversation = ChannelConversation::query()->sole();
    expect($conversation->thread_key)->toBe('42')
        ->and($conversation->session->origin)->toBe(Channel::Telegram)
        ->and($conversation->session->messages()->where('role', 'user')->count())->toBe(2);

    expect(($this->calls)('sendMessage')[0]['text'])->toBe('_Working on it…_')
        ->and(($this->calls)('editMessageText')[0])->toMatchArray(['chat_id' => '42', 'message_id' => 101, 'text' => 'Pipeline is $1.2M.']);

    ($this->update)($bot, ($this->message)('/new', id: 3))->assertOk();
    ($this->update)($bot, ($this->message)('hello again', id: 4))->assertOk();

    expect(ChannelConversation::query()->count())->toBe(2);
});

it('answers in a group only when mentioned or replied to, and keeps the thread of replies', function () {
    WorkspaceAgent::fake(['First answer.', 'Follow-up answer.']);
    $bot = ($this->connected)();
    ($this->link)($bot);
    $group = ['id' => -100, 'type' => 'supergroup'];

    ($this->update)($bot, ($this->message)('just chatting', $group, 1))->assertOk();
    expect(ChannelConversation::query()->count())->toBe(0);

    ($this->update)($bot, ($this->message)('@acme_sales_bot what is the pipeline?', $group, 2))->assertOk();
    $conversation = ChannelConversation::query()->sole();
    expect($conversation->session->messages()->first()->content)->toBe('what is the pipeline?');

    // Replying to the bot's answer (message 101) carries the conversation on.
    ($this->update)($bot, ($this->message)('and Q2?', $group, 3, ['reply_to_message' => ['message_id' => 101, 'from' => ['id' => 777, 'is_bot' => true]]]))->assertOk();

    expect(ChannelConversation::query()->count())->toBe(1)
        ->and($conversation->session->messages()->where('role', 'user')->count())->toBe(2);
});

it('takes a question\'s answer from its button', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);
    $bot = ($this->connected)();
    ($this->link)($bot);

    ($this->update)($bot, ($this->message)('numbers please'))->assertOk();

    $keyboard = collect(($this->calls)('editMessageText'))->first(fn (array $call): bool => isset($call['reply_markup']))['reply_markup']['inline_keyboard'];
    expect($keyboard[0][0]['text'])->toBe('EMEA')
        ->and(strlen($keyboard[0][0]['callback_data']))->toBeLessThanOrEqual(64);

    ($this->update)($bot, ['update_id' => 9100, 'callback_query' => [
        'id' => 'cb1', 'from' => ['id' => 42, 'first_name' => 'Owner'], 'data' => $keyboard[0][0]['callback_data'],
        'message' => ['message_id' => 101, 'chat' => ['id' => 42], 'text' => 'Which region?'],
    ]])->assertOk();

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending)
        ->and(($this->calls)('answerCallbackQuery')[0]['text'])->toBe('Done');
});

it('disconnects the bot, removing its webhook', function () {
    ($this->connected)();
    Passport::actingAs($this->owner);

    $this->deleteJson($this->url)->assertNoContent();

    expect(TelegramBot::query()->count())->toBe(0)
        ->and(ChannelDeployment::query()->count())->toBe(0)
        ->and(($this->calls)('deleteWebhook'))->toHaveCount(1);
});

it('hands a document sent to the bot to the agent, with its caption', function () {
    Storage::fake();
    WorkspaceAgent::fake(['Got it.']);
    $bot = ($this->connected)();
    ($this->link)($bot);

    $update = ($this->message)('', extra: ['caption' => 'summarise this', 'document' => ['file_id' => 'doc-1', 'file_name' => 'notes.txt', 'mime_type' => 'text/plain', 'file_size' => 40]]);
    unset($update['message']['text']);

    ($this->update)($bot, $update)->assertOk();

    $message = ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->sole();

    expect($message->content)->toBe('summarise this')
        ->and($message->attachments()->sole())->filename->toBe('notes.txt')->mime_type->toBe('text/plain')
        ->and(($this->calls)('getFile')[0]['file_id'])->toBe('doc-1');
});

it('answers two bots that get the same update id', function () {
    WorkspaceAgent::fake(['From the first.', 'From the second.']);
    $first = ($this->connected)();
    ($this->link)($first);
    $otherAgent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support Bot']);
    $second = TelegramBot::factory()->forAgent($otherAgent)->create(['bot_id' => '888']);
    ChannelDeployment::factory()->on($second, $otherAgent)->create(['channel' => Channel::Telegram]);
    ($this->link)($second);

    ($this->update)($first, ($this->message)('hello'))->assertOk();
    ($this->update)($second, ($this->message)('hello'))->assertOk();

    expect(ChannelConversation::query()->count())->toBe(2);
});
