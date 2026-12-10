<?php

namespace App\Services\SuperAdmin\System;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Channels\ChannelStatus;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\ChannelSetting;
use App\Models\Channels\ChannelStatusChange;
use App\Services\Channels\ChannelSettings;

/**
 * How many of each channel's replies failed to send lately, against the
 * thresholds its settings set (`auto_pause_*`), and the failure watch:
 * a channel with auto-pause on that crosses them goes into maintenance
 * (it keeps working, the app warns people), and comes back once the rate
 * is under them again, but only when the watch put it there. Nothing is
 * ever disabled automatically.
 */
class ChannelFailureRates
{
    public function __construct(
        private readonly ChannelSettings $settings,
        private readonly SuperAdminChannelSettingsService $channels,
    ) {}

    /**
     * @return array{total: int, failed: int, rate: int, window_minutes: int, threshold: int, min_messages: int, over: bool}
     */
    public function for(Channel $channel): array
    {
        $setting = $this->settings->for($channel);
        $window = max(1, $setting->auto_pause_window_minutes ?? 15);
        $threshold = $setting->auto_pause_failure_rate ?? 50;
        $minimum = $setting->auto_pause_min_messages ?? 20;

        $outbound = ChannelMessage::query()
            ->where('channel', $channel)
            ->where('direction', ChannelMessageDirection::Outbound)
            ->whereIn('status', [ChannelMessageStatus::Sent, ChannelMessageStatus::Failed])
            ->where('updated_at', '>=', now()->subMinutes($window));

        $total = (clone $outbound)->count();
        $failed = (clone $outbound)->where('status', ChannelMessageStatus::Failed)->count();
        $rate = $total === 0 ? 0 : (int) round($failed * 100 / $total);

        return [
            'total' => $total,
            'failed' => $failed,
            'rate' => $rate,
            'window_minutes' => $window,
            'threshold' => $threshold,
            'min_messages' => $minimum,
            'over' => $total >= $minimum && $rate >= $threshold,
        ];
    }

    /**
     * Puts channels whose failure rate is over their threshold into
     * maintenance, and takes back out the ones the watch put there that
     * have recovered.
     *
     * @return array{paused: list<string>, recovered: list<string>}
     */
    public function watch(): array
    {
        $paused = [];
        $recovered = [];

        ChannelSetting::query()->where('auto_pause_enabled', true)->get()->each(function (ChannelSetting $setting) use (&$paused, &$recovered): void {
            $channel = $setting->channel;
            $rate = $this->for($channel);

            if ($rate['over'] && $setting->status === ChannelStatus::Enabled) {
                $this->channels->changeStatus(
                    $channel,
                    ChannelStatus::Maintenance,
                    "{$rate['rate']}% of {$rate['total']} replies failed in the last {$rate['window_minutes']} minutes.",
                    null,
                    ChannelStatusChange::SOURCE_AUTO_PAUSE,
                    'none',
                );
                $paused[] = $channel->value;
            } elseif (! $rate['over'] && $setting->status === ChannelStatus::Maintenance && $setting->status_set_by_system) {
                $this->channels->changeStatus(
                    $channel,
                    ChannelStatus::Enabled,
                    "Replies are sending again ({$rate['rate']}% failed in the last {$rate['window_minutes']} minutes).",
                    null,
                    ChannelStatusChange::SOURCE_AUTO_PAUSE,
                    'none',
                );
                $recovered[] = $channel->value;
            }
        });

        return ['paused' => $paused, 'recovered' => $recovered];
    }
}
