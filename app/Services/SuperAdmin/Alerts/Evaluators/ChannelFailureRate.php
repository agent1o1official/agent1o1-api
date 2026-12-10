<?php

namespace App\Services\SuperAdmin\Alerts\Evaluators;

use Agent1o1\Agents\Enums\Channel;
use App\Models\SuperAdmin\AlertRule;
use App\Services\SuperAdmin\Alerts\AlertEvaluator;
use App\Services\SuperAdmin\Alerts\AlertSignal;
use App\Services\SuperAdmin\System\ChannelFailureRates;

/**
 * An agent channel whose replies are failing to send: over the failure
 * rate, out of at least the number of messages, its own channel settings
 * set (`ChannelFailureRates`). One signal per channel.
 */
class ChannelFailureRate implements AlertEvaluator
{
    public function __construct(private readonly ChannelFailureRates $rates) {}

    public static function type(): string
    {
        return 'channel_failure_rate';
    }

    public static function defaults(): array
    {
        return [];
    }

    public function evaluate(AlertRule $rule): array
    {
        $signals = [];

        foreach (Channel::external() as $channel) {
            $rate = $this->rates->for($channel);

            if ($rate['over']) {
                $signals[] = new AlertSignal(
                    $channel->value,
                    "{$channel->label()} replies are failing: {$rate['rate']}% of {$rate['total']} in the last {$rate['window_minutes']} minutes.",
                    ['channel' => $channel->value, ...$rate],
                );
            }
        }

        return $signals;
    }
}
