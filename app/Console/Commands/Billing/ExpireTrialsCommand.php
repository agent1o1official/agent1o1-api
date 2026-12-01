<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Subscription;
use App\Services\Billing\Gateways\GatewayManager;
use Illuminate\Console\Command;
use Throwable;

/**
 * The gateway owns the trial → paid transition (it attempts the first charge
 * at `trial_ends_at` and reports the outcome by webhook), but that
 * webhook can be missed. This is the backstop: any subscription whose local
 * `trial_ends_at` has passed while its mirrored `status` still reads
 * `trialing` gets re-synced straight from its gateway, so a missed webhook can't
 * leave a workspace looking like it's still on trial indefinitely.
 */
class ExpireTrialsCommand extends Command
{
    protected $signature = 'billing:expire-trials';

    protected $description = 'Re-syncs subscriptions whose trial has ended but are still locally marked as trialing.';

    public function handle(GatewayManager $gateways): int
    {
        $stale = Subscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->get();

        $synced = 0;

        foreach ($stale as $subscription) {
            try {
                $gateways->forSubscription($subscription)->syncSubscription($subscription);
                $synced++;
            } catch (Throwable $exception) {
                // One unreachable gateway must not stop the rest being synced.
                report($exception);
            }
        }

        $this->info("Re-synced {$synced} stale trial subscription(s).");

        if ($synced < $stale->count()) {
            $this->warn(($stale->count() - $synced).' could not be reached at their gateway and will be retried next run.');
        }

        return self::SUCCESS;
    }
}
