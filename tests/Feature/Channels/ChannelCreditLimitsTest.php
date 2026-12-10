<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Billing\CreditTransactionType;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentMessage;
use App\Models\Agents\AgentSession;
use App\Models\Billing\CreditTransaction;
use App\Models\Channels\AgentChannelLimit;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\TelegramBot;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);
    $this->url = "/api/v1/workspaces/{$this->workspace->id}/agents/{$this->agent->id}/channels/limits";

    $this->spend = function (Channel $origin, int $credits, ?Agent $agent = null): void {
        $session = AgentSession::factory()->create(['workspace_id' => $this->workspace->id, 'agent_id' => ($agent ?? $this->agent)->id, 'origin' => $origin]);
        $message = AgentMessage::factory()->forSession($session)->create();

        CreditTransaction::query()->create([
            'workspace_id' => $this->workspace->id,
            'usage_period_id' => $this->workspace->currentUsagePeriod()->id,
            'source_type' => CreditTransactionType::AgentStep,
            'source_id' => $message->id,
            'credits' => $credits,
        ]);
    };
});

it('shows each channel\'s limit and what the agent spent there this month', function () {
    Passport::actingAs($this->owner);
    ($this->spend)(Channel::Slack, 30);
    ($this->spend)(Channel::Slack, 12);
    ($this->spend)(Channel::Web, 500);
    ($this->spend)(Channel::Slack, 99, Agent::factory()->forWorkspace($this->workspace)->create());
    AgentChannelLimit::factory()->create(['agent_id' => $this->agent->id, 'channel' => Channel::Slack, 'monthly_credits' => 100]);

    $limits = collect($this->getJson($this->url)->assertOk()->json('data.limits'))->keyBy('channel');

    expect($limits['slack'])->monthly_credits->toBe(100)->spent->toBe(42)
        ->and($limits['telegram'])->monthly_credits->toBeNull()->spent->toBe(0)
        ->and($limits)->not->toHaveKey('web');
});

it('sets and clears a limit', function () {
    Passport::actingAs($this->owner);

    $this->putJson($this->url, ['channel' => 'telegram', 'monthly_credits' => 250])->assertOk();
    expect(AgentChannelLimit::query()->sole())->monthly_credits->toBe(250)->channel->toBe(Channel::Telegram);

    $this->putJson($this->url, ['channel' => 'telegram', 'monthly_credits' => null])->assertOk();
    expect(AgentChannelLimit::query()->count())->toBe(0);

    $this->putJson($this->url, ['channel' => 'web', 'monthly_credits' => 5])->assertUnprocessable();
});

it('only lets people who manage agents set limits', function () {
    $member = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $member->id, 'role' => Role::Member, 'joined_at' => now()]);
    Passport::actingAs($member);

    $this->putJson($this->url, ['channel' => 'slack', 'monthly_credits' => 10])->assertForbidden();
});

it('stops answering on a channel once its monthly credits are spent', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 5]])]);

    $bot = TelegramBot::factory()->forAgent($this->agent)->create();
    ChannelDeployment::factory()->on($bot, $this->agent)->create(['channel' => Channel::Telegram]);
    ChannelIdentity::query()->create([
        'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot', 'connection_id' => $bot->id,
        'external_user_id' => '42', 'user_id' => $this->owner->id, 'linked_at' => now(), 'checked_at' => now(),
    ]);
    AgentChannelLimit::factory()->create(['agent_id' => $this->agent->id, 'channel' => Channel::Telegram, 'monthly_credits' => 50]);
    ($this->spend)(Channel::Telegram, 50);

    $this->postJson("/api/hooks/channels/telegram/{$bot->id}", [
        'update_id' => 1,
        'message' => ['message_id' => 1, 'from' => ['id' => 42, 'first_name' => 'Owner', 'is_bot' => false], 'chat' => ['id' => 42, 'type' => 'private'], 'text' => 'hello'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

    $sent = collect(Http::recorded())->map(fn (array $pair): HttpRequest => $pair[0])
        ->filter(fn (HttpRequest $request): bool => str_ends_with($request->url(), '/sendMessage'))
        ->map(fn (HttpRequest $request): string => $request->data()['text']);

    expect($sent->implode(' '))->toContain('used its monthly credits for Telegram')
        ->and(ChannelConversation::query()->count())->toBe(0);
});
