<?php

namespace App\Services\Billing\Gateways\Stripe;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Plan;
use Carbon\CarbonImmutable;

/**
 * Translates a Stripe subscription object into the columns of a local
 * `Subscription`. Pure: reads an array, returns an array, so the same
 * mapping serves webhooks, API responses and the trial backstop alike.
 */
class StripeSubscriptionMapper
{
    /**
     * @param  array<string, mixed>  $object  A Stripe `subscription` object.
     * @return array{gateway: PaymentGateway, gateway_id: string, gateway_customer_id: string|null, status: SubscriptionStatus, gateway_price: string|null, quantity: int|null, interval: BillingInterval|null, plan_id: string|null, trial_ends_at: CarbonImmutable|null, ends_at: CarbonImmutable|null, current_period_starts_at: CarbonImmutable|null, current_period_ends_at: CarbonImmutable|null}
     */
    public function attributes(array $object): array
    {
        $item = $object['items']['data'][0] ?? [];
        $priceId = $item['price']['id'] ?? null;
        $plan = $this->plan($object, $priceId);
        $status = SubscriptionStatus::tryFrom((string) ($object['status'] ?? '')) ?? SubscriptionStatus::Incomplete;
        $trialEndsAt = $this->timestamp($object['trial_end'] ?? null);
        $periodEnd = $this->timestamp($object['current_period_end'] ?? $item['current_period_end'] ?? null);

        return [
            'gateway' => PaymentGateway::Stripe,
            'gateway_id' => (string) $object['id'],
            'gateway_customer_id' => is_string($object['customer'] ?? null) ? $object['customer'] : ($object['customer']['id'] ?? null),
            'status' => $status,
            'gateway_price' => $priceId,
            'quantity' => isset($item['quantity']) ? (int) $item['quantity'] : null,
            'interval' => $this->interval($plan, $priceId, $item['price']['recurring'] ?? null),
            'plan_id' => $plan?->id,
            'trial_ends_at' => $trialEndsAt,
            'ends_at' => $this->endsAt($object, $status, $trialEndsAt, $periodEnd),
            'current_period_starts_at' => $this->timestamp($object['current_period_start'] ?? $item['current_period_start'] ?? null),
            'current_period_ends_at' => $periodEnd,
        ];
    }

    /**
     * When the subscription stops entitling: the end of the paid (or trial)
     * period for a cancellation scheduled there, the scheduled date for one
     * set to a specific time, or when it actually ended.
     *
     * @param  array<string, mixed>  $object
     */
    private function endsAt(array $object, SubscriptionStatus $status, ?CarbonImmutable $trialEndsAt, ?CarbonImmutable $periodEnd): ?CarbonImmutable
    {
        if ($status === SubscriptionStatus::Canceled || $status === SubscriptionStatus::IncompleteExpired) {
            return $this->timestamp($object['ended_at'] ?? $object['canceled_at'] ?? null) ?? CarbonImmutable::now();
        }

        if (($object['cancel_at_period_end'] ?? false) === true) {
            return $status === SubscriptionStatus::Trialing && $trialEndsAt !== null ? $trialEndsAt : $periodEnd;
        }

        return $this->timestamp($object['cancel_at'] ?? null);
    }

    /**
     * The plan the subscription pays for: the id our checkout stamped on it,
     * else whichever plan sells its price.
     *
     * @param  array<string, mixed>  $object
     */
    private function plan(array $object, ?string $priceId): ?Plan
    {
        $planId = $object['metadata']['plan_id'] ?? null;
        $plan = is_string($planId) ? Plan::query()->find($planId) : null;

        if ($priceId !== null) {
            $byPrice = Plan::findByGatewayPrice(PaymentGateway::Stripe, $priceId);

            // The price is the source of truth after a swap made outside the
            // app (the Stripe dashboard, say): metadata keeps the original plan.
            return $byPrice ?? $plan;
        }

        return $plan;
    }

    /**
     * @param  array<string, mixed>|null  $recurring
     */
    private function interval(?Plan $plan, ?string $priceId, ?array $recurring): ?BillingInterval
    {
        if ($plan !== null && $priceId !== null) {
            $interval = $plan->intervalForGatewayPrice(PaymentGateway::Stripe, $priceId);

            if ($interval !== null) {
                return $interval;
            }
        }

        return match ([$recurring['interval'] ?? null, (int) ($recurring['interval_count'] ?? 1)]) {
            ['month', 1] => BillingInterval::Monthly,
            ['month', 3] => BillingInterval::Quarterly,
            ['year', 1], ['month', 12] => BillingInterval::Yearly,
            default => null,
        };
    }

    private function timestamp(mixed $value): ?CarbonImmutable
    {
        return is_numeric($value) ? CarbonImmutable::createFromTimestampUTC((int) $value) : null;
    }
}
