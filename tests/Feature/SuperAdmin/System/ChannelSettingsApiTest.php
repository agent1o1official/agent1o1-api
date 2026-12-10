<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelStatus;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Jobs\Channels\NotifyChannelInterestJob;
use App\Jobs\Channels\NotifyChannelStatusChangeJob;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelInterest;
use App\Models\Channels\ChannelSetting;
use App\Models\Channels\ChannelStatusChange;
use App\Models\Channels\TelegramBot;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use App\Models\User;
use App\Notifications\Agents\ChannelAvailableNotification;
use App\Notifications\Agents\ChannelPausedNotification;
use App\Notifications\Agents\ChannelResumedNotification;
use App\Services\Channels\ChannelSettings;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->operator = superAdmin(SuperAdminRole::Operator);
    $this->headers = superAdminHeaders($this->operator);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create();

    $this->deployTelegram = function (): ChannelDeployment {
        $bot = TelegramBot::factory()->forAgent($this->agent)->create();

        return ChannelDeployment::factory()->on($bot, $this->agent)->create(['channel' => Channel::Telegram]);
    };

    $this->patchChannel = fn (string $channel, array $body) => $this->withHeaders($this->headers)->patchJson(saUrl("system/channel-settings/{$channel}"), $body);
});

it('lists every agent channel with its status, setup check and use', function () {
    ($this->deployTelegram)();

    $channels = collect($this->withHeaders($this->headers)->getJson(saUrl('system/channel-settings'))->assertOk()->json('data.channels'))->keyBy('channel');

    expect($channels->keys()->all())->toBe(array_map(fn (Channel $channel): string => $channel->value, Channel::external()))
        ->and($channels['telegram'])->toMatchArray(['status' => 'enabled', 'label' => 'Telegram'])
        ->and($channels['telegram']['configuration']['status'])->toBe('ok')
        ->and($channels['telegram']['adoption'])->toMatchArray(['deployments' => 1, 'workspaces' => 1, 'paused_deployments' => 0]);
});

it('lets any super admin read channels but only system managers change them', function () {
    $viewer = superAdminHeaders(superAdmin(SuperAdminRole::Viewer));

    $this->withHeaders($viewer)->getJson(saUrl('system/channel-settings/telegram'))->assertOk();
    $this->withHeaders($viewer)->patchJson(saUrl('system/channel-settings/telegram'), ['tagline' => 'Hi', 'reason' => 'Changing the copy'])->assertForbidden();
});

it('has no settings for the web app, the API or an unknown channel', function (string $channel) {
    $this->withHeaders($this->headers)->getJson(saUrl("system/channel-settings/{$channel}"))->assertNotFound();
})->with(['web', 'api', 'fax']);

it('saves copy, order and limits with a reason, and audits the change', function () {
    ($this->patchChannel)('hosted', ['tagline' => 'A page anyone can use', 'planned' => ['Custom domains'], 'sort_order' => 1, 'limits' => ['daily_message_limit' => 30]])
        ->assertUnprocessable()->assertJsonValidationErrors('reason');

    ($this->patchChannel)('hosted', ['tagline' => 'A page anyone can use', 'planned' => ['Custom domains'], 'sort_order' => 1, 'limits' => ['daily_message_limit' => 30], 'reason' => 'New launch copy'])
        ->assertOk()
        ->assertJsonPath('data.channel.limits.daily_message_limit.effective', 30);

    $settings = app(ChannelSettings::class);
    expect($settings->for(Channel::Hosted))->tagline->toBe('A page anyone can use')->planned->toBe(['Custom domains'])
        ->and(array_key_first($settings->all()))->toBe('hosted')
        ->and(SuperAdminAuditLog::query()->where('action', 'system.channel.updated')->sole()->reason)->toBe('New launch copy');
});

it('refuses a limit the channel does not have, and an unknown plan', function () {
    ($this->patchChannel)('telegram', ['limits' => ['daily_message_limit' => 30], 'reason' => 'Trying a page limit'])->assertStatus(422);
    ($this->patchChannel)('telegram', ['allowed_plan_ids' => [fake()->uuid()], 'reason' => 'Pro plans only for now'])->assertStatus(422);
});

it('closes a live channel only with a fresh code, records it and tells the workspaces it pauses', function () {
    Bus::fake([NotifyChannelStatusChangeJob::class]);
    ($this->deployTelegram)();

    ($this->patchChannel)('telegram', ['status' => 'disabled', 'reason' => 'Telegram API outage'])
        ->assertUnprocessable()->assertJsonValidationErrors('totp_code');

    ($this->patchChannel)('telegram', stepUp($this->operator, ['status' => 'disabled', 'reason' => 'Telegram API outage', 'notify' => 'email']))
        ->assertOk();

    $change = ChannelStatusChange::query()->sole();
    expect(app(ChannelSettings::class)->status(Channel::Telegram))->toBe(ChannelStatus::Disabled)
        ->and($change)->from_status->toBe(ChannelStatus::Enabled)->to_status->toBe(ChannelStatus::Disabled)
        ->source->toBe('admin')->affected_deployments->toBe(1)->changed_by->toBe($this->operator->id)
        ->and(ChannelDeployment::query()->sole()->enabled)->toBeTrue()
        ->and(SuperAdminAuditLog::query()->where('action', 'system.channel.status_changed')->exists())->toBeTrue();

    Bus::assertDispatched(NotifyChannelStatusChangeJob::class, fn (NotifyChannelStatusChangeJob $job): bool => $job->pausedWorkspaceIds === [$this->workspace->id]
        && $job->resumedWorkspaceIds === [] && $job->sendEmail);
});

it('sends paused and resumed notices to owners and admins, and counts them', function () {
    Notification::fake();
    ($this->deployTelegram)();

    ($this->patchChannel)('telegram', stepUp($this->operator, ['status' => 'coming_soon', 'reason' => 'Holding back for now']))->assertOk();
    ($this->patchChannel)('telegram', ['status' => 'enabled', 'reason' => 'Back after the fix'])->assertOk();

    Notification::assertSentTo($this->owner, ChannelPausedNotification::class);
    Notification::assertSentTo($this->owner, ChannelResumedNotification::class);
    expect(ChannelStatusChange::query()->pluck('notified_workspaces')->all())->toBe([1, 1]);
});

it('tells nobody when asked not to, or when nothing was live', function () {
    Bus::fake([NotifyChannelStatusChangeJob::class]);

    ($this->patchChannel)('whatsapp', stepUp($this->operator, ['status' => 'coming_soon', 'reason' => 'Not ready yet']))->assertOk();
    ($this->deployTelegram)();
    ($this->patchChannel)('telegram', ['status' => 'maintenance', 'reason' => 'Slow Telegram API', 'notify' => 'none'])->assertOk();

    Bus::assertNotDispatched(NotifyChannelStatusChangeJob::class);
});

it('says what a status change would touch before it is made', function () {
    ($this->deployTelegram)();

    $this->withHeaders($this->headers)->getJson(saUrl('system/channel-settings/telegram/impact?status=disabled'))
        ->assertOk()
        ->assertJsonPath('data.paused.deployments', 1)
        ->assertJsonPath('data.paused.workspaces', 1)
        ->assertJsonPath('data.workspaces_sample.0.name', 'Acme');

    $this->withHeaders($this->headers)->getJson(saUrl('system/channel-settings/telegram/impact?status=maintenance'))
        ->assertOk()->assertJsonPath('data.deployments', 0);
});

it('refuses opening a channel that is not set up on this server', function () {
    config(['assistant.channels.slack.client_id' => null, 'assistant.channels.slack.client_secret' => null, 'assistant.channels.slack.signing_secret' => null]);
    ChannelSetting::factory()->forChannel(Channel::Slack, ChannelStatus::ComingSoon)->create();

    ($this->patchChannel)('slack', ['status' => 'enabled', 'reason' => 'Opening Slack today'])
        ->assertStatus(422)->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'ASSISTANT_SLACK_CLIENT_ID'));

    expect(app(ChannelSettings::class)->status(Channel::Slack))->toBe(ChannelStatus::ComingSoon);
});

it('keeps a channel that is not built closed, whatever is asked or stored', function (Channel $channel) {
    $this->withHeaders($this->headers)->getJson(saUrl("system/channel-settings/{$channel->value}"))
        ->assertOk()
        ->assertJsonPath('data.channel.built', false)
        ->assertJsonPath('data.channel.status', 'disabled');

    ($this->patchChannel)($channel->value, ['status' => 'enabled', 'reason' => 'Trying to open it'])
        ->assertStatus(422)->assertJsonPath('message', fn (string $message): bool => str_contains($message, "isn't built yet"));
    ($this->patchChannel)($channel->value, ['available_from' => now()->addDay()->toIso8601String(), 'scheduled_status' => 'beta', 'reason' => 'Launch it tomorrow'])
        ->assertStatus(422);
    ($this->patchChannel)($channel->value, ['status' => 'coming_soon', 'reason' => 'Show it as coming soon'])->assertOk();

    ChannelSetting::query()->where('channel', $channel)->update(['status' => ChannelStatus::Enabled]);
    app(ChannelSettings::class)->forget();

    expect(app(ChannelSettings::class)->status($channel))->toBe(ChannelStatus::Disabled);
})->with([Channel::Sms, Channel::Mcp]);

it('keeps the history of status changes, newest first', function () {
    ($this->patchChannel)('telegram', ['status' => 'maintenance', 'reason' => 'Slow Telegram API'])->assertOk();
    ($this->patchChannel)('telegram', ['status' => 'enabled', 'reason' => 'Telegram is fast again'])->assertOk();

    $changes = $this->withHeaders($this->headers)->getJson(saUrl('system/channel-settings/telegram/history'))->assertOk()->json('data.changes');

    expect(array_column($changes, 'to_status'))->toBe(['enabled', 'maintenance'])
        ->and($changes[0]['changed_by']['email'])->toBe($this->operator->email);
});

it('lets beta workspaces in and out, pausing a workspace taken out', function () {
    Bus::fake([NotifyChannelStatusChangeJob::class, NotifyChannelInterestJob::class]);
    ChannelSetting::factory()->forChannel(Channel::Telegram, ChannelStatus::Beta)->create();
    ($this->deployTelegram)();
    $url = saUrl('system/channel-settings/telegram/beta-workspaces');

    $this->withHeaders($this->headers)->postJson($url, ['workspace_id' => $this->workspace->id, 'note' => 'Design partner', 'reason' => 'Early access for Acme'])->assertCreated();

    $listed = $this->withHeaders($this->headers)->getJson($url)->assertOk()->json('data.workspaces');
    expect($listed)->toHaveCount(1)->and($listed[0])->toMatchArray(['name' => 'Acme', 'note' => 'Design partner', 'deployments' => 1])
        ->and(ChannelDeployment::query()->live()->count())->toBe(1);

    $this->withHeaders($this->headers)->deleteJson("{$url}/{$this->workspace->id}", ['reason' => 'Beta for Acme is over'])->assertOk();

    expect(ChannelBetaWorkspace::query()->count())->toBe(0)
        ->and(ChannelDeployment::query()->live()->count())->toBe(0);
    Bus::assertDispatched(NotifyChannelStatusChangeJob::class, fn (NotifyChannelStatusChangeJob $job): bool => $job->pausedWorkspaceIds === [$this->workspace->id]);
});

it('shows who is waiting on a channel, and tells them once it opens to them', function () {
    Notification::fake();
    ChannelSetting::factory()->forChannel(Channel::Whatsapp, ChannelStatus::ComingSoon)->create();
    ChannelInterest::factory()->in($this->workspace, $this->owner)->wantsNotice()->create(['channel' => Channel::Whatsapp, 'views' => 3]);
    ChannelInterest::factory()->create(['channel' => Channel::Whatsapp]);

    $this->withHeaders($this->headers)->getJson(saUrl('system/channel-settings/whatsapp/interests'))
        ->assertOk()
        ->assertJsonPath('data.totals', ['people' => 2, 'workspaces' => 2, 'views' => 4, 'waiting' => 1, 'notified' => 0]);

    ($this->patchChannel)('whatsapp', ['status' => 'enabled', 'reason' => 'WhatsApp is live'])->assertOk();

    Notification::assertSentToTimes($this->owner, ChannelAvailableNotification::class, 1);
    expect(ChannelInterest::query()->whereNotNull('notified_at')->count())->toBe(1);
});
