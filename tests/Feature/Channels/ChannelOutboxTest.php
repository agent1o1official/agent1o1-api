<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelMessageStatus;
use App\Mail\Agents\AgentEmailReply;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\TelegramBot;
use App\Models\User;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelOutbox;
use App\Services\Channels\ChannelReply;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();
    $bot = TelegramBot::factory()->forAgent($agent)->create();
    $deployment = ChannelDeployment::factory()->on($bot, $agent)->create(['channel' => Channel::Telegram]);

    $this->conversation = ChannelConversation::factory()->forDeployment($deployment)->create(['channel' => Channel::Telegram, 'thread_key' => '42', 'context' => ['chat_id' => '42']]);
    $this->outbox = app(ChannelOutbox::class);

    $this->sentTexts = fn (): array => collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_ends_with($pair[0]->url(), '/sendMessage'))
        ->map(fn (array $pair): string => (string) $pair[0]->data()['text'])
        ->values()
        ->all();
});

it('leaves a reply to be tried again while the channel is down, and sends it once', function () {
    Http::fake(['api.telegram.org/*' => Http::sequence()
        ->push('Bad Gateway', 502)
        ->push(['ok' => true, 'result' => ['message_id' => 7]])]);

    expect(fn () => $this->outbox->send($this->conversation, 'run:1:final', ChannelReply::text('Hello.')))
        ->toThrow(ChannelApiException::class);

    $row = $this->outbox->send($this->conversation, 'run:1:final', ChannelReply::text('Hello.'));

    expect($row->status)->toBe(ChannelMessageStatus::Sent)
        ->and($row->attempts)->toBe(2);

    $this->outbox->send($this->conversation, 'run:1:final', ChannelReply::text('Hello.'));

    expect(($this->sentTexts)())->toHaveCount(2);
});

it('keeps the bot\'s token out of what it records when Telegram can\'t be reached', function () {
    Http::fake(fn (HttpRequest $request) => throw new ConnectionException("cURL error 28: timed out for {$request->url()}"));

    expect(fn () => $this->outbox->send($this->conversation, 'run:2:final', ChannelReply::text('Hello.')))
        ->toThrow(ChannelApiException::class);

    $error = $this->conversation->messages()->sole()->error;

    expect($error)->toContain('connection_failed')
        ->not->toContain((string) $this->conversation->connection->bot_token);
});

it('posts the reply new when its placeholder can no longer be edited', function () {
    Http::fake([
        'api.telegram.org/bot*/editMessageText' => Http::response(['ok' => false, 'description' => 'Bad Request: message to edit not found'], 400),
        'api.telegram.org/bot*/sendMessage' => Http::sequence()
            ->push(['ok' => true, 'result' => ['message_id' => 7]])
            ->push(['ok' => true, 'result' => ['message_id' => 8]]),
    ]);

    $this->outbox->send($this->conversation, 'run:3:placeholder', ChannelReply::text('Working on it'));
    $row = $this->outbox->send($this->conversation, 'run:3:final', ChannelReply::text('The answer.'), replacing: 'run:3:placeholder');

    expect($row->status)->toBe(ChannelMessageStatus::Sent)
        ->and(($this->sentTexts)())->toBe(['Working on it', 'The answer.']);
});

it('sends a reply longer than one message as several, losing none of it', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);

    $paragraphs = collect(range(1, 60))->map(fn (int $number): string => "Paragraph {$number}: ".str_repeat('word ', 40))->map(fn (string $text): string => trim($text));

    $this->outbox->send($this->conversation, 'run:4:final', ChannelReply::text($paragraphs->implode("\n\n")));

    $parts = ($this->sentTexts)();

    expect(count($parts))->toBeGreaterThan(1)
        ->and(max(array_map('mb_strlen', $parts)))->toBeLessThanOrEqual(4096)
        ->and(implode("\n\n", $parts))->toBe($paragraphs->implode("\n\n"));
});

it('sends only the parts still missing when a long reply is tried again', function () {
    Http::fake(['api.telegram.org/*' => Http::sequence()
        ->push(['ok' => true, 'result' => ['message_id' => 7]])
        ->push('Bad Gateway', 502)
        ->push(['ok' => true, 'result' => ['message_id' => 8]])]);

    $long = ChannelReply::text(str_repeat('a', 3000)."\n\n".str_repeat('b', 3000));

    expect(fn () => $this->outbox->send($this->conversation, 'run:5:final', $long))->toThrow(ChannelApiException::class);

    $row = $this->outbox->send($this->conversation, 'run:5:final', $long);

    expect($row->status)->toBe(ChannelMessageStatus::Sent)
        ->and($row->external_message_id)->toBe('42:8')
        ->and(array_map(fn (string $text): string => $text[0], ($this->sentTexts)()))->toBe(['a', 'b', 'b']);
});

it('never posts a long reply again whole once its placeholder holds the first part', function () {
    Http::fake([
        'api.telegram.org/bot*/editMessageText' => Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/bot*/sendMessage' => Http::sequence()
            ->push(['ok' => true, 'result' => ['message_id' => 7]])
            ->push(['ok' => false, 'description' => 'Bad Request: message is too long'], 400),
    ]);

    $this->outbox->send($this->conversation, 'run:6:placeholder', ChannelReply::text('Working on it'));
    $row = $this->outbox->send($this->conversation, 'run:6:final', ChannelReply::text(str_repeat('a', 3000)."\n\n".str_repeat('b', 3000)), replacing: 'run:6:placeholder');

    expect($row->status)->toBe(ChannelMessageStatus::Failed)
        ->and(($this->sentTexts)())->toHaveCount(2);
});

it('keeps a Chinese reply that fits in one message whole', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);

    $this->outbox->send($this->conversation, 'run:7:final', ChannelReply::text(str_repeat('中', 3000)));

    expect(($this->sentTexts)())->toBe([str_repeat('中', 3000)]);
});

it('sends an email reply as written, under a message id no mail server would accept', function () {
    Mail::to('owner@example.test')->send(new AgentEmailReply('sales@agents.example.test', 'Sales Bot', 'Q3', "I can't: a < b & c", null, '<not an address>', '<not an address>'));

    $sent = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

    expect($sent->getTextBody())->toContain("I can't: a < b & c")
        ->and($sent->getHeaders()->get('In-Reply-To')->getBodyAsString())->toBe('<not an address>');
});
