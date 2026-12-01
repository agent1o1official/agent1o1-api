<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\PlanGrantSource;
use App\Enums\Billing\PlanGrantStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\Subscription;
use App\Notifications\Billing\SubscriptionEndingNotification;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Console\Command;

/**
 * Reminds a workspace shortly before paid access runs out: a subscription
 * canceled to end at the close of its period, or a non-referral plan grant
 * with an expiry (referral time has its own reminder). Each row is reminded
 * once, via `ending_notified_at` / `expiry_notified_at`.
 */
class NotifySubscriptionEndingCommand extends Command
{
    protected $signature = 'billing:notify-subscription-ending';

    protected $description = 'Notifies workspaces whose canceled subscription or granted plan time is about to run out.';

    public function __construct(private readonly NotificationDispatcher $dispatcher)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $windowEnd = now()->addDays((int) config('billing.subscription_ending_warning_days', 3));
        $notified = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->whereNull('ending_notified_at')
            ->whereBetween('ends_at', [now(), $windowEnd])
            ->with(['workspace', 'plan'])
            ->chunkById(100, function ($subscriptions) use (&$notified): void {
                foreach ($subscriptions as $subscription) {
                    if ($subscription->workspace !== null) {
                        $this->dispatcher->dispatch(
                            $this->dispatcher->ownersAndAdmins($subscription->workspace),
                            new SubscriptionEndingNotification($subscription->workspace, $subscription->plan?->name, $subscription->ends_at),
                        );
                    }

                    $subscription->markEndingNotified();
                    $notified++;
                }
            });

        PlanGrant::query()
            ->where('status', PlanGrantStatus::Active)
            ->where('source', '!=', PlanGrantSource::Referral)
            ->whereNull('expiry_notified_at')
            ->whereBetween('expires_at', [now(), $windowEnd])
            ->with(['workspace', 'plan'])
            ->chunkById(100, function ($grants) use (&$notified): void {
                foreach ($grants as $grant) {
                    if ($grant->workspace !== null) {
                        $this->dispatcher->dispatch(
                            $this->dispatcher->ownersAndAdmins($grant->workspace),
                            new SubscriptionEndingNotification($grant->workspace, $grant->plan?->name, $grant->expires_at),
                        );
                    }

                    $grant->update(['expiry_notified_at' => now()]);
                    $notified++;
                }
            });

        $this->info("Sent {$notified} subscription-ending reminder(s).");

        return self::SUCCESS;
    }
}
