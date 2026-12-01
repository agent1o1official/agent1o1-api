<?php

namespace App\Services\Billing\Gateways\Razorpay;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Plan;
use Carbon\CarbonImmutable;

/**
 * Translates a Razorpay subscription entity into the columns of a local
 * `Subscription`.
 *
 * Razorpay's lifecycle (https://razorpay.com/docs/payments/subscriptions/states)
 * maps onto the normalised statuses like so:
 *
 * | Razorpay        | Local                                                |
 * |-----------------|------------------------------------------------------|
 * | created         | incomplete: nothing authorised yet                   |
 * | authenticated   | trialing while the first charge is in the future     |
 * |                 | (`start_at`), else incomplete                        |
 * | active          | active                                               |
 * | pending         | past_due: a renewal charge failed, Razorpay retries  |
 * | halted          | unpaid: retries exhausted                            |
 * | paused          | paused                                               |
 * | cancelled       | canceled                                             |
 * | completed       | canceled: every billing cycle has been charged       |
 * | expired         | incomplete_expired: never authorised in time         |
 */
class RazorpaySubscriptionMapper
{
    /**
     * @param  array<string, mixed>  $entity  A Razorpay `subscription` entity.
     * @return array{gateway: PaymentGateway, gateway_id: string, gateway_customer_id: string|null, status: SubscriptionStatus, gateway_price: string|null, quantity: int|null, interval: BillingInterval|null, plan_id: string|null, trial_ends_at: CarbonImmutable|null, ends_at: CarbonImmutable|null, current_period_starts_at: CarbonImmutable|null, current_period_ends_at: CarbonImmutable|null}
     */
    public function attributes(array $entity, bool $cancelAtCycleEnd = false): array
    {
        $notes = is_array($entity['notes'] ?? null) ? $entity['notes'] : [];
        $razorpayPlanId = $entity['plan_id'] ?? null;
        $plan = $this->plan($notes, $razorpayPlanId);
        $startAt = $this->timestamp($entity['start_at'] ?? null);
        $status = $this->status((string) ($entity['status'] ?? 'created'), $startAt);
        $currentEnd = $this->timestamp($entity['current_end'] ?? null);

        return [
            'gateway' => PaymentGateway::Razorpay,
            'gateway_id' => (string) $entity['id'],
            'gateway_customer_id' => $entity['customer_id'] ?? null,
            'status' => $status,
            'gateway_price' => $razorpayPlanId,
            'quantity' => isset($entity['quantity']) ? (int) $entity['quantity'] : 1,
            'interval' => $this->interval($notes, $plan, $razorpayPlanId),
            'plan_id' => $plan?->id,
            'trial_ends_at' => $status === SubscriptionStatus::Trialing ? $startAt : null,
            'ends_at' => $this->endsAt($entity, $status, $currentEnd, $cancelAtCycleEnd),
            'current_period_starts_at' => $this->timestamp($entity['current_start'] ?? null),
            'current_period_ends_at' => $currentEnd,
        ];
    }

    public function status(string $razorpayStatus, ?CarbonImmutable $startAt = null): SubscriptionStatus
    {
        return match ($razorpayStatus) {
            'authenticated' => $startAt?->isFuture() ? SubscriptionStatus::Trialing : SubscriptionStatus::Incomplete,
            'active' => SubscriptionStatus::Active,
            'pending' => SubscriptionStatus::PastDue,
            'halted' => SubscriptionStatus::Unpaid,
            'paused' => SubscriptionStatus::Paused,
            'cancelled', 'completed' => SubscriptionStatus::Canceled,
            'expired' => SubscriptionStatus::IncompleteExpired,
            default => SubscriptionStatus::Incomplete,
        };
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    private function endsAt(array $entity, SubscriptionStatus $status, ?CarbonImmutable $currentEnd, bool $cancelAtCycleEnd): ?CarbonImmutable
    {
        if ($status === SubscriptionStatus::Canceled || $status === SubscriptionStatus::IncompleteExpired) {
            return $this->timestamp($entity['ended_at'] ?? null) ?? CarbonImmutable::now();
        }

        if ($cancelAtCycleEnd) {
            return $currentEnd ?? $this->timestamp($entity['charge_at'] ?? null);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $notes
     */
    private function plan(array $notes, ?string $razorpayPlanId): ?Plan
    {
        if ($razorpayPlanId !== null) {
            $byPlan = Plan::findByGatewayPrice(PaymentGateway::Razorpay, $razorpayPlanId);

            if ($byPlan !== null) {
                return $byPlan;
            }
        }

        // A Razorpay plan an admin has since replaced: the id our checkout
        // stamped on the subscription still names the plan it pays for.
        return isset($notes['plan_id']) ? Plan::query()->find($notes['plan_id']) : null;
    }

    /**
     * @param  array<string, mixed>  $notes
     */
    private function interval(array $notes, ?Plan $plan, ?string $razorpayPlanId): ?BillingInterval
    {
        if ($plan !== null && $razorpayPlanId !== null) {
            $interval = $plan->intervalForGatewayPrice(PaymentGateway::Razorpay, $razorpayPlanId);

            if ($interval !== null) {
                return $interval;
            }
        }

        return BillingInterval::tryFrom((string) ($notes['interval'] ?? ''));
    }

    private function timestamp(mixed $value): ?CarbonImmutable
    {
        return is_numeric($value) && (int) $value > 0 ? CarbonImmutable::createFromTimestampUTC((int) $value) : null;
    }
}
