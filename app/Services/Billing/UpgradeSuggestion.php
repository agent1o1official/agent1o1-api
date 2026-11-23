<?php

namespace App\Services\Billing;

use App\Enums\Billing\BillingInterval;
use App\Models\Billing\Plan;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Builder;

/**
 * Picks the plan to offer a workspace that is running out of credits: the
 * next one up from what it has now, among the plans a customer can actually
 * buy. Used by the "credits low" and "out of credits" notifications and by
 * the 402 the API returns when a run is refused, so the frontend can show a
 * one-click upgrade at the moment the workspace needs it most.
 *
 * Returns `null` when there is nothing better to sell: the workspace is on
 * the top plan, or no higher plan is on sale.
 */
class UpgradeSuggestion
{
    /**
     * @return array{plan_id: string, slug: string, name: string, credits_monthly: int, credit_multiplier: float|null, interval: string, price_cents: int, path: string}|null
     */
    public function for(Workspace $workspace): ?array
    {
        $current = $workspace->currentPlan();
        $next = $this->nextPlanUp($current);

        if ($next === null) {
            return null;
        }

        $interval = $this->sellingInterval($next);

        if ($interval === null) {
            return null;
        }

        $currentCredits = $current?->creditsMonthly() ?? 0;

        return [
            'plan_id' => (string) $next->getKey(),
            'slug' => $next->slug,
            'name' => $next->name,
            'credits_monthly' => $next->creditsMonthly(),
            'credit_multiplier' => $currentCredits > 0 ? round($next->creditsMonthly() / $currentCredits, 1) : null,
            'interval' => $interval->value,
            'price_cents' => $next->priceFor($interval),
            'path' => '/'.rawurlencode((string) $workspace->getKey()).'/settings/billing/plans?upgrade='.rawurlencode($next->slug),
        ];
    }

    /**
     * One sentence for a notification body, or an empty string when there is
     * nothing to offer.
     *
     * @param  array{name: string, credits_monthly: int, credit_multiplier: float|null, interval: string, price_cents: int}|null  $upgrade
     */
    public static function sentence(?array $upgrade): string
    {
        if ($upgrade === null) {
            return '';
        }

        $credits = number_format($upgrade['credits_monthly']);
        $price = '$'.number_format($upgrade['price_cents'] / 100, $upgrade['price_cents'] % 100 === 0 ? 0 : 2);
        $multiplier = $upgrade['credit_multiplier'] !== null && $upgrade['credit_multiplier'] > 1
            ? ' ('.rtrim(rtrim(number_format($upgrade['credit_multiplier'], 1), '0'), '.').'x what you have now)'
            : '';

        return " Upgrade to {$upgrade['name']} for {$credits} credits a month{$multiplier}, from {$price}/{$upgrade['interval']}.";
    }

    /**
     * The cheapest on-sale plan that gives more credits than `$current` and
     * is not a lower tier (a cheap plan carrying extra credits is no upgrade).
     */
    private function nextPlanUp(?Plan $current): ?Plan
    {
        return Plan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->whereNull('archived_at')
            ->when($current !== null, fn (Builder $query) => $query->where('credits_monthly', '>', $current->creditsMonthly()))
            ->orderBy('credits_monthly')
            ->get()
            ->first(fn (Plan $plan): bool => $this->sellingInterval($plan) !== null
                && ($current === null || $plan->reaches($current)));
    }

    /**
     * Monthly when it is on sale, otherwise the first recurring interval that
     * is: an upgrade offer has to be something the checkout will accept.
     */
    private function sellingInterval(Plan $plan): ?BillingInterval
    {
        foreach ([BillingInterval::Monthly, BillingInterval::Quarterly, BillingInterval::Yearly] as $interval) {
            if ($plan->isSoldOn($interval)) {
                return $interval;
            }
        }

        return null;
    }
}
