<?php

namespace App\Services\SuperAdmin\Pricing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\Plan;
use App\Models\SuperAdmin\SuperAdmin;
use App\Services\Billing\Gateways\Razorpay\RazorpayClient;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Keeps a plan's Razorpay Plans in line with its amounts. A Razorpay Plan is
 * immutable (period, interval and amount are fixed when it is created), so
 * a missing one, or one whose amount no longer matches the plan's price, is
 * replaced by a new one. Subscribers already on the old Razorpay Plan keep
 * paying it: their subscription still names our plan in its notes.
 *
 * Lifetime needs no Razorpay Plan; it is charged as a plain order.
 */
class RazorpayPlanSync
{
    public function __construct(
        private readonly RazorpayClient $razorpay,
        private readonly PricingChangeLogger $log,
    ) {}

    /**
     * @return array{applied: bool, plans: array<string, string>}
     */
    public function sync(SuperAdmin $actor, Plan $plan, bool $dryRun, string $reason): array
    {
        $this->ensureConfigured();

        $report = ['applied' => ! $dryRun, 'plans' => []];
        $toCreate = [];

        foreach ($this->recurringIntervals() as $interval) {
            $amount = $plan->priceFor($interval);
            $planId = $plan->gatewayPriceId(PaymentGateway::Razorpay, $interval);

            $status = match (true) {
                $amount <= 0 => 'unpriced',
                $planId === null => 'missing',
                default => $this->statusOf($planId, $amount),
            };

            $report['plans'][$interval->value] = $status;

            if ($amount > 0 && $status !== 'ok') {
                $toCreate[$interval->value] = $amount;
            }
        }

        if ($dryRun || $toCreate === []) {
            return $report;
        }

        $before = [];
        $after = [];

        foreach ($toCreate as $value => $amount) {
            $interval = BillingInterval::from($value);
            $column = (string) $interval->gatewayPriceColumn(PaymentGateway::Razorpay);

            $created = $this->razorpay->post('plans', [
                'period' => $interval === BillingInterval::Yearly ? 'yearly' : 'monthly',
                'interval' => $interval === BillingInterval::Quarterly ? 3 : 1,
                'item' => [
                    'name' => "{$plan->name} ({$interval->label()})",
                    'amount' => $amount,
                    'currency' => strtoupper((string) config('payments.currency')),
                    'description' => (string) $plan->description,
                ],
                'notes' => ['plan_id' => (string) $plan->id, 'interval' => $value],
            ]);

            $before[$column] = $plan->getAttribute($column);
            $after[$column] = (string) $created['id'];
            $plan->setAttribute($column, (string) $created['id']);
            $report['plans'][$value] = 'created';
        }

        $plan->updated_by = $actor->id;
        $plan->save();

        $this->log->record($actor, 'plan', 'razorpay_synced', $plan, $before, $after, $reason);

        return $report;
    }

    /**
     * Links existing Razorpay Plans by hand, after checking each exists and
     * charges the plan's amount, so a typo can't sell the wrong price.
     *
     * @param  array<string, string|null>  $planIds  Interval value => Razorpay plan id, or null to unlink.
     */
    public function link(SuperAdmin $actor, Plan $plan, array $planIds, string $reason): Plan
    {
        $before = [];
        $after = [];

        foreach ($planIds as $value => $planId) {
            $interval = BillingInterval::from($value);
            $column = $interval->gatewayPriceColumn(PaymentGateway::Razorpay);

            if ($column === null) {
                continue;
            }

            if ($planId !== null) {
                $this->ensureConfigured();

                $status = $this->statusOf($planId, $plan->priceFor($interval));

                if ($status !== 'ok') {
                    throw new HttpException(422, "Razorpay plan [{$planId}] can't be used for {$interval->label()}: {$status}.");
                }
            }

            $before[$column] = $plan->getAttribute($column);
            $after[$column] = $planId;
            $plan->setAttribute($column, $planId);
        }

        $plan->updated_by = $actor->id;
        $plan->save();

        $this->log->record($actor, 'plan', 'razorpay_linked', $plan, $before, $after, $reason);

        return $plan;
    }

    private function statusOf(string $planId, int $expectedAmount): string
    {
        $remote = $this->razorpay->find("plans/{$planId}");

        return match (true) {
            $remote === null => 'missing_in_razorpay',
            (int) ($remote['item']['amount'] ?? -1) !== $expectedAmount => 'amount_mismatch',
            strtolower((string) ($remote['item']['currency'] ?? '')) !== strtolower((string) config('payments.currency')) => 'currency_mismatch',
            default => 'ok',
        };
    }

    /**
     * @return list<BillingInterval>
     */
    private function recurringIntervals(): array
    {
        return array_values(array_filter(BillingInterval::cases(), fn (BillingInterval $interval): bool => $interval->isRecurring()));
    }

    private function ensureConfigured(): void
    {
        if (blank(config('payments.gateways.razorpay.key_id')) || blank(config('payments.gateways.razorpay.key_secret'))) {
            throw new HttpException(409, 'Razorpay is not configured: set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET first.');
        }
    }
}
