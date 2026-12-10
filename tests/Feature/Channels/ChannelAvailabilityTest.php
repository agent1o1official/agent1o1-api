<?php

use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Channels\ChannelStatus;
use App\Models\Agents\Agent;
use App\Models\Billing\Plan;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\ChannelInterest;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\ChannelSetting;
use App\Models\Channels\TelegramBot;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test']);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);
    $this->base = "/api/v1/workspaces/{$this->workspace->id}";

    $this->channelOptions = function (): array {
        Passport::actingAs($this->owner);

        return $this->getJson("{$this->base}/channels/options")->assertOk()->json('data.channels');
    };

    $this->telegram = function (): TelegramBot {
        $bot = TelegramBot::factory()->forAgent($this->agent)->create();
        ChannelDeployment::factory()->on($bot, $this->agent)->create(['channel' => Channel::Telegram]);
        ChannelIdentity::query()->create([
            'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot', 'connection_id' => $bot->id,
            'external_user_id' => '42', 'user_id' => $this->owner->id, 'linked_at' => now(), 'checked_at' => now(),
        ]);

        return $bot;
    };

    $this->sendTelegram = fn (TelegramBot $bot, int $id = 1) => $this->postJson("/api/hooks/channels/telegram/{$bot->id}", [
        'update_id' => 9000 + $id,
        'message' => ['message_id' => $id, 'from' => ['id' => 42, 'first_name' => 'Owner', 'is_bot' => false], 'chat' => ['id' => 42, 'type' => 'private'], 'text' => 'what is the pipeline?'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret']);

    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 100, 'id' => 777, 'username' => 'acme_bot', 'is_bot' => true]])]);
});

it('lists every channel as available, in order, until a super admin changes it', function () {
    $channels = ($this->channelOptions)();

    expect(array_keys($channels))->toBe(array_map(fn (Channel $channel): string => $channel->value, Channel::external()))
        ->and($channels['telegram'])->toMatchArray(['state' => 'available', 'status' => 'enabled', 'badge' => null, 'notify_requested' => false]);
});

it('shows each status the way a workspace should see it', function (ChannelStatus $status, bool $deployed, string $state) {
    ChannelSetting::factory()->forChannel(Channel::Telegram, $status)->create(['coming_soon_message' => 'Soon.']);

    if ($deployed) {
        ($this->telegram)();
    }

    expect(($this->channelOptions)()['telegram']['state'])->toBe($state);
})->with([
    'maintenance' => [ChannelStatus::Maintenance, false, 'maintenance'],
    'coming soon' => [ChannelStatus::ComingSoon, false, 'coming_soon'],
    'coming soon with a deployment' => [ChannelStatus::ComingSoon, true, 'paused'],
    'disabled' => [ChannelStatus::Disabled, false, 'hidden'],
    'disabled with a deployment' => [ChannelStatus::Disabled, true, 'paused'],
    'beta, not on the list' => [ChannelStatus::Beta, false, 'coming_soon'],
]);

it('opens a beta channel to the workspaces on its list, with a beta badge', function () {
    ChannelSetting::factory()->forChannel(Channel::Telegram, ChannelStatus::Beta)->create();
    ChannelBetaWorkspace::factory()->create(['channel' => Channel::Telegram, 'workspace_id' => $this->workspace->id]);

    expect(($this->channelOptions)()['telegram'])->toMatchArray(['state' => 'available', 'status' => 'beta', 'badge' => 'beta']);
});

it('asks for an upgrade, naming the plans, when the workspace\'s plan doesn\'t include the channel', function () {
    $pro = Plan::factory()->create(['name' => 'Pro']);
    ChannelSetting::factory()->forChannel(Channel::Telegram)->create(['allowed_plan_ids' => [$pro->id]]);

    expect(($this->channelOptions)()['telegram'])->toMatchArray(['state' => 'upgrade_required', 'plans' => ['Pro']]);

    $subscribed = subscribeWorkspaceTo($pro);
    $member = $subscribed->owner;
    Passport::actingAs($member);

    $this->getJson("/api/v1/workspaces/{$subscribed->id}/channels/options")->assertOk()->assertJsonPath('data.channels.telegram.state', 'available');
});

it('shows a badge until it runs out, and the super admin\'s copy', function () {
    $setting = ChannelSetting::factory()->forChannel(Channel::Telegram)->create([
        'badge' => ChannelBadge::New, 'badge_until' => now()->addDay(), 'tagline' => 'Bots for everyone.', 'planned' => ['Groups'],
    ]);

    expect(($this->channelOptions)()['telegram'])->toMatchArray(['badge' => 'new', 'tagline' => 'Bots for everyone.', 'planned' => ['Groups']]);

    $setting->update(['badge_until' => now()->subMinute()]);

    expect(($this->channelOptions)()['telegram']['badge'])->toBeNull();
});

it('refuses setting up, or switching back on, a channel the workspace can\'t use', function () {
    ChannelSetting::factory()->forChannel(Channel::Telegram, ChannelStatus::ComingSoon)->create(['coming_soon_message' => 'Telegram lands in March.']);
    Passport::actingAs($this->owner);

    $this->putJson("{$this->base}/agents/{$this->agent->id}/channels/telegram", ['bot_token' => '777:'.str_repeat('a', 35)])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Telegram lands in March.');
    $this->postJson("{$this->base}/agents/{$this->agent->id}/channels", ['channel' => 'telegram'])->assertUnprocessable();

    $deployment = ChannelDeployment::factory()->hosted($this->agent, 'acme-help')->create(['enabled' => false]);
    ChannelSetting::factory()->forChannel(Channel::Hosted, ChannelStatus::Disabled)->create();

    $this->patchJson("{$this->base}/agents/{$this->agent->id}/channels/{$deployment->id}", ['enabled' => true])->assertUnprocessable();
    $this->patchJson("{$this->base}/agents/{$this->agent->id}/channels/{$deployment->id}", ['enabled' => false])->assertOk();

    expect(TelegramBot::query()->count())->toBe(0)->and($deployment->fresh()->enabled)->toBeFalse();
});

it('leaves messages on a paused channel unanswered, and answers again once it is back', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);
    $bot = ($this->telegram)();
    $setting = ChannelSetting::factory()->forChannel(Channel::Telegram, ChannelStatus::Disabled)->create();

    ($this->sendTelegram)($bot)->assertOk();

    expect(ChannelMessage::query()->sole())->status->toBe(ChannelMessageStatus::Ignored)->error->toBe(ChannelMessage::PLATFORM_PAUSED)
        ->and(ChannelConversation::query()->count())->toBe(0)
        ->and(ChannelDeployment::query()->sole()->enabled)->toBeTrue();
    Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/sendMessage'));

    $setting->update(['status' => ChannelStatus::Enabled]);
    ($this->sendTelegram)($bot, 2)->assertOk();

    expect(ChannelConversation::query()->count())->toBe(1);
});

it('leaves messages unanswered for a workspace whose plan no longer includes the channel', function () {
    $bot = ($this->telegram)();
    ChannelSetting::factory()->forChannel(Channel::Telegram)->create(['allowed_plan_ids' => [Plan::factory()->create()->id]]);

    ($this->sendTelegram)($bot)->assertOk();

    expect(ChannelMessage::query()->sole()->error)->toBe(ChannelMessage::PLATFORM_PAUSED)
        ->and(ChannelConversation::query()->count())->toBe(0);
});

it('takes a hosted page offline while the channel is closed', function () {
    ChannelDeployment::factory()->hosted($this->agent, 'acme-help')->create();
    $this->getJson('/api/v1/a/acme-help')->assertOk();

    ChannelSetting::factory()->forChannel(Channel::Hosted, ChannelStatus::ComingSoon)->create();

    $this->getJson('/api/v1/a/acme-help')->assertNotFound();
});

it('counts views of a coming-soon channel and keeps a notify request', function () {
    ChannelSetting::factory()->forChannel(Channel::Whatsapp, ChannelStatus::ComingSoon)->create();
    Passport::actingAs($this->owner);
    $url = "{$this->base}/channels/whatsapp/interest";

    $this->postJson($url)->assertOk()->assertJsonPath('data.notify_requested', false);
    $this->postJson($url, ['notify' => true])->assertOk()->assertJsonPath('data.notify_requested', true);

    expect(ChannelInterest::query()->sole())->views->toBe(2)->notify_requested_at->not->toBeNull()
        ->and(($this->channelOptions)()['whatsapp']['notify_requested'])->toBeTrue();

    $this->postJson($url, ['notify' => false])->assertOk()->assertJsonPath('data.notify_requested', false);
});

it('refuses interest in a channel that is already open, or that does not exist', function () {
    Passport::actingAs($this->owner);

    $this->postJson("{$this->base}/channels/telegram/interest", ['notify' => true])->assertUnprocessable();
    $this->postJson("{$this->base}/channels/web/interest")->assertNotFound();

    expect(ChannelInterest::query()->count())->toBe(0);
});

it('uses the platform\'s limits where the agent and page set none', function () {
    ChannelSetting::factory()->forChannel(Channel::Hosted)->create(['limits' => ['daily_message_limit' => 40, 'default_monthly_credits' => 500]]);
    Passport::actingAs($this->owner);

    $this->getJson("{$this->base}/channels/options")->assertOk()->assertJsonPath('data.hosted.daily_message_limit', 40);

    $limits = collect($this->getJson("{$this->base}/agents/{$this->agent->id}/channels/limits")->assertOk()->json('data.limits'))->keyBy('channel');

    expect($limits['hosted'])->toMatchArray(['monthly_credits' => null, 'platform_default' => 500]);
});
