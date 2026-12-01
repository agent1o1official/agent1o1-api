<?php

namespace App\Services\SuperAdmin\Operations\Checks;

use App\Models\Billing\WebhookFailure;
use App\Services\SuperAdmin\Operations\CheckResult;
use App\Services\SuperAdmin\Operations\OperationsCheck;

/**
 * Payment gateway webhook events (Stripe or Razorpay) our handler failed on
 * and that still need replaying.
 */
class PaymentWebhooksCheck implements OperationsCheck
{
    public function key(): string
    {
        return 'payment_webhooks';
    }

    public function evaluate(): CheckResult
    {
        $failures = WebhookFailure::query()->unresolved();
        $count = (clone $failures)->count();

        if ($count === 0) {
            return CheckResult::ok('No payment gateway events are failing.');
        }

        $oldest = (clone $failures)->min('first_failed_at');
        $hours = (int) config('operations.checks.webhook_fail_after_hours');
        $label = "{$count} payment gateway ".($count === 1 ? 'event has' : 'events have').' failed';

        return $oldest !== null && now()->diffInHours($oldest, true) >= $hours
            ? CheckResult::fail("{$label}, the oldest for over {$hours} hours.")
            : CheckResult::warn("{$label} and need replaying.");
    }
}
