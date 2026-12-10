<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Changelog\ChangelogStatus;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Channels\ChannelStatus;
use App\Jobs\Channels\NotifyChannelInterestJob;
use App\Models\Changelog\ChangelogEntry;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\ChannelSetting;
use App\Models\Channels\ChannelStatusChange;
use App\Models\SuperAdmin\AlertRule;
use App\Services\Channels\ChannelSettings;
use App\Services\SuperAdmin\Alerts\Evaluators\ChannelFailureRate;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    $this->admin = superAdmin();

    $this->replies = function (int $sent, int $failed, Channel $channel = Channel::Telegram): void {
        foreach ([[ChannelMessageStatus::Sent, $sent], [ChannelMessageStatus::Failed, $failed]] as [$status, $count]) {
            for ($i = 0; $i < $count; $i++) {
                ChannelMessage::factory()->create([
                    'channel' => $channel, 'direction' => ChannelMessageDirection::Outbound, 'status' => $status,
                    'idempotency_key' => "run:{$channel->value}:{$status->value}:{$i}:final",
                ]);
            }
        }
    };
});

it('launches a channel at its scheduled time, publishing its changelog entry and badging it new', function () {
    Bus::fake([NotifyChannelInterestJob::class]);
    $entry = ChangelogEntry::factory()->create(['status' => ChangelogStatus::Draft, 'published_at' => null]);
    ChannelSetting::factory()->forChannel(Channel::Whatsapp, ChannelStatus::ComingSoon)->create([
        'available_from' => now()->addHour(), 'scheduled_status' => ChannelStatus::Enabled,
        'launch_changelog_entry_id' => $entry->id, 'launch_scheduled_by' => $this->admin->id,
    ]);

    $this->artisan('channels:launch-due')->assertSuccessful();
    expect(app(ChannelSettings::class)->status(Channel::Whatsapp))->toBe(ChannelStatus::ComingSoon);

    $this->travel(61)->minutes();
    $this->artisan('channels:launch-due')->assertSuccessful();

    $setting = app(ChannelSettings::class)->for(Channel::Whatsapp);
    expect($setting)->status->toBe(ChannelStatus::Enabled)->badge->toBe(ChannelBadge::New)->available_from->toBeNull()->scheduled_status->toBeNull()
        ->and($setting->badge_until->isFuture())->toBeTrue()
        ->and($entry->fresh()->status)->toBe(ChangelogStatus::Published)
        ->and(ChannelStatusChange::query()->sole()->source)->toBe('schedule');
    Bus::assertDispatched(NotifyChannelInterestJob::class);

    $this->artisan('channels:launch-due')->assertSuccessful();
    expect(ChannelStatusChange::query()->count())->toBe(1);
});

it('puts a channel with auto-pause into maintenance while replies fail, and back once they send', function () {
    ChannelSetting::factory()->forChannel(Channel::Telegram)->create(['auto_pause_enabled' => true, 'auto_pause_failure_rate' => 50, 'auto_pause_min_messages' => 4]);
    ($this->replies)(1, 3);

    $this->artisan('channels:watch-failures')->assertSuccessful();

    $setting = app(ChannelSettings::class)->for(Channel::Telegram);
    expect($setting)->status->toBe(ChannelStatus::Maintenance)->status_set_by_system->toBeTrue()
        ->and(ChannelStatusChange::query()->sole()->source)->toBe('auto_pause');

    ChannelMessage::query()->update(['updated_at' => now()->subHour()]);
    $this->artisan('channels:watch-failures')->assertSuccessful();

    expect(app(ChannelSettings::class)->status(Channel::Telegram))->toBe(ChannelStatus::Enabled);
});

it('leaves channels alone that have auto-pause off, too few messages, or a maintenance a person set', function () {
    ChannelSetting::factory()->forChannel(Channel::Telegram)->create(['auto_pause_enabled' => false]);
    ChannelSetting::factory()->forChannel(Channel::Discord)->create(['auto_pause_enabled' => true, 'auto_pause_min_messages' => 20]);
    ChannelSetting::factory()->forChannel(Channel::Whatsapp, ChannelStatus::Maintenance)->create(['auto_pause_enabled' => true, 'status_set_by_system' => false]);
    ($this->replies)(0, 10);
    ($this->replies)(0, 3, Channel::Discord);

    $this->artisan('channels:watch-failures')->assertSuccessful();

    $settings = app(ChannelSettings::class);
    expect($settings->status(Channel::Telegram))->toBe(ChannelStatus::Enabled)
        ->and($settings->status(Channel::Discord))->toBe(ChannelStatus::Enabled)
        ->and($settings->status(Channel::Whatsapp))->toBe(ChannelStatus::Maintenance)
        ->and(ChannelStatusChange::query()->count())->toBe(0);
});

it('raises an alert for each channel whose replies fail over its threshold', function () {
    ChannelSetting::factory()->forChannel(Channel::Telegram)->create(['auto_pause_min_messages' => 4, 'auto_pause_failure_rate' => 50]);
    ($this->replies)(1, 3);
    ($this->replies)(10, 0, Channel::Discord);

    $signals = app(ChannelFailureRate::class)->evaluate(new AlertRule);

    expect($signals)->toHaveCount(1)
        ->and($signals[0]->fingerprint)->toBe('telegram')
        ->and($signals[0]->context)->toMatchArray(['rate' => 75, 'total' => 4]);
});
