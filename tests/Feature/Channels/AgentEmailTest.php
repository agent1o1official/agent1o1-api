<?php

use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use App\Mail\Agents\AgentEmailReply;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentAction;
use App\Models\Agents\AgentSession;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Responses\Data\ToolCall;

beforeEach(function () {
    config([
        'assistant.channels.email.inbound_token' => 'inbound-secret',
        'assistant.channels.email.require_authentication' => true,
        'assistant.brand.inbound_domain' => 'mail.example.test',
        'channels.email.domain' => 'agents.example.test',
        'channels.email.authserv_id' => 'mx.example',
        'app.frontend_url' => 'https://app.example.test',
    ]);

    Mail::fake();

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);
    ChannelDeployment::factory()->email($this->agent, 'sales')->create();

    $this->email = fn (array $overrides = []): array => [
        'FromFull' => ['Email' => 'Owner@Example.test', 'Name' => 'Owner'],
        'ToFull' => [['Email' => 'sales@agents.example.test']],
        'Subject' => 'Q3 numbers',
        'MessageID' => 'm-1',
        'TextBody' => 'What did Acme order last quarter?',
        'Headers' => [
            ['Name' => 'Message-ID', 'Value' => '<m-1@example.test>'],
            ['Name' => 'Authentication-Results', 'Value' => 'mx.example; dkim=pass header.d=example.test'],
        ],
        ...$overrides,
    ];

    $this->post = fn (array $payload) => $this->postJson('/api/hooks/assistant/email?token=inbound-secret', $payload);
});

it('answers mail to the agent\'s address from that address, threaded under it', function () {
    WorkspaceAgent::fake(['Acme ordered 40 seats.']);

    ($this->post)(($this->email)())->assertOk();

    $session = ChannelConversation::query()->sole()->session;
    expect($session->origin)->toBe(Channel::Email)
        ->and($session->agent_id)->toBe($this->agent->id)
        ->and($session->title)->toBe('Q3 numbers')
        ->and($session->messages()->oldest('id')->first()->content)->toBe("Subject: Q3 numbers\n\nWhat did Acme order last quarter?");

    Mail::assertSent(AgentEmailReply::class, fn (AgentEmailReply $mail): bool => $mail->hasTo('owner@example.test')
        && $mail->fromAddress === 'sales@agents.example.test'
        && $mail->fromName === 'Sales Bot'
        && $mail->body === 'Acme ordered 40 seats.'
        && $mail->inReplyTo === '<m-1@example.test>');
});

it('keeps a reply to the thread in the same conversation', function () {
    WorkspaceAgent::fake(['First.', 'Second.']);

    ($this->post)(($this->email)())->assertOk();
    ($this->post)(($this->email)([
        'MessageID' => 'm-2',
        'Subject' => 'Re: Q3 numbers',
        'TextBody' => 'And the quarter before?',
        'Headers' => [
            ['Name' => 'Message-ID', 'Value' => '<m-2@example.test>'],
            ['Name' => 'References', 'Value' => '<m-1@example.test> <reply-1@agents.example.test>'],
            ['Name' => 'Authentication-Results', 'Value' => 'mx.example; spf=pass smtp.mailfrom=owner@example.test'],
        ],
    ]))->assertOk();

    $session = ChannelConversation::query()->sole()->session;
    expect($session->messages()->where('role', 'user')->oldest('id')->pluck('content')->last())->toBe('And the quarter before?');
    Mail::assertSent(AgentEmailReply::class, 2);
});

it('drops mail from strangers and from senders that fail SPF and DKIM, without replying', function () {
    ($this->post)(($this->email)(['FromFull' => ['Email' => 'stranger@example.test']]))->assertOk();
    ($this->post)(($this->email)(['MessageID' => 'm-3', 'Headers' => [['Name' => 'Message-ID', 'Value' => '<m-3@example.test>']]]))->assertOk();

    expect(AgentSession::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('only trusts the receiving server\'s results for the From domain itself', function (array $headers, bool $answered) {
    WorkspaceAgent::fake(['Hello.']);

    ($this->post)(($this->email)(['Headers' => [['Name' => 'Message-ID', 'Value' => '<m-9@example.test>'], ...$headers]]))->assertOk();

    expect(AgentSession::query()->count())->toBe($answered ? 1 : 0);
})->with([
    'DKIM for the From domain' => [[['Name' => 'Authentication-Results', 'Value' => 'mx.example; dkim=pass header.d=example.test']], true],
    'DMARC pass' => [[['Name' => 'Authentication-Results', 'Value' => 'mx.example; spf=fail; dmarc=pass header.from=example.test']], true],
    'SPF for a subdomain envelope' => [[['Name' => 'Received-SPF', 'Value' => 'Pass (sender SPF authorized) envelope-from=bounces@mail.example.test']], true],
    'DKIM for another domain' => [[['Name' => 'Authentication-Results', 'Value' => 'mx.example; dkim=pass header.d=attacker.test']], false],
    'SPF for another domain' => [[['Name' => 'Authentication-Results', 'Value' => 'mx.example; spf=pass smtp.mailfrom=me@attacker.test']], false],
    'a pass from a server that is not ours' => [[['Name' => 'Authentication-Results', 'Value' => 'forged; dmarc=pass header.from=example.test']], false],
    'a pass the sender wrote below the server\'s fail' => [[
        ['Name' => 'Authentication-Results', 'Value' => 'mx.example; dkim=none; spf=fail smtp.mailfrom=attacker.test'],
        ['Name' => 'Authentication-Results', 'Value' => 'forged; dkim=pass header.d=example.test'],
    ], false],
]);

it('trusts no Authentication-Results while the receiving server is not named', function () {
    config(['channels.email.authserv_id' => null]);
    WorkspaceAgent::fake(['Hello.']);

    ($this->post)(($this->email)())->assertOk();

    expect(AgentSession::query()->count())->toBe(0);
});

it('gives each agent copied on an email its own conversation and reply', function () {
    WorkspaceAgent::fake(['From sales.', 'From support.']);
    $support = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    ChannelDeployment::factory()->email($support, 'support')->create();

    ($this->post)(($this->email)(['CcFull' => [['Email' => 'support@agents.example.test']]]))->assertOk();

    expect(ChannelConversation::query()->count())->toBe(2);
    Mail::assertSent(AgentEmailReply::class, fn (AgentEmailReply $mail): bool => $mail->fromAddress === 'support@agents.example.test');
    Mail::assertSent(AgentEmailReply::class, fn (AgentEmailReply $mail): bool => $mail->fromAddress === 'sales@agents.example.test');
});

it('ignores mail to an address that is switched off', function () {
    ChannelDeployment::query()->update(['enabled' => false]);

    ($this->post)(($this->email)())->assertOk();

    expect(AgentSession::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('spells out a question\'s options and takes the emailed reply as the answer', function () {
    WorkspaceAgent::fake([
        new ToolCall('q-1', 'ask_user', ['question' => 'Which region?', 'options' => ['EMEA', 'US']]),
        'EMEA it is.',
    ]);

    ($this->post)(($this->email)())->assertOk();

    Mail::assertSent(AgentEmailReply::class, fn (AgentEmailReply $mail): bool => str_contains($mail->body, '*Which region?*')
        && str_contains($mail->body, 'Reply with one of: EMEA, US')
        && $mail->footer === 'Reply to answer.');

    ($this->post)(($this->email)([
        'MessageID' => 'm-2',
        'TextBody' => 'EMEA',
        'Headers' => [
            ['Name' => 'Message-ID', 'Value' => '<m-2@example.test>'],
            ['Name' => 'In-Reply-To', 'Value' => '<m-1@example.test>'],
            ['Name' => 'Authentication-Results', 'Value' => 'mx.example; dkim=pass header.d=example.test'],
        ],
    ]))->assertOk();

    expect(AgentAction::query()->sole()->status)->not->toBe(AgentActionStatus::Pending);
    Mail::assertSent(AgentEmailReply::class, fn (AgentEmailReply $mail): bool => $mail->body === 'EMEA it is.');
});

it('needs the provider\'s token', function () {
    $this->postJson('/api/hooks/assistant/email?token=wrong', ($this->email)())->assertNotFound();

    expect(AgentSession::query()->count())->toBe(0);
});

it('hands attached files to the agent, leaving out inline images and files it can\'t read', function () {
    Storage::fake();
    WorkspaceAgent::fake(['Read it.']);

    ($this->post)(($this->email)(['Attachments' => [
        ['Name' => 'orders.csv', 'ContentType' => 'text/csv', 'ContentLength' => 30, 'Content' => base64_encode("customer,seats\nAcme,40\n")],
        ['Name' => 'logo.png', 'ContentType' => 'image/png', 'ContentLength' => 70, 'ContentID' => 'logo@sig', 'Content' => base64_encode('png')],
        ['Name' => 'setup.exe', 'ContentType' => 'application/octet-stream', 'ContentLength' => 4, 'Content' => base64_encode("MZ\x90\x00")],
    ]]))->assertOk();

    $message = ChannelConversation::query()->sole()->session->messages()->where('role', 'user')->sole();

    expect($message->attachments()->pluck('filename')->all())->toBe(['orders.csv'])
        ->and($message->content)->toContain("couldn't read: setup.exe")
        ->and($message->content)->not->toContain('logo.png');
});
