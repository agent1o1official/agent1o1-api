<?php

namespace App\Services\Referrals;

use App\Enums\Billing\PaymentGateway;
use App\Models\Referrals\Referral;
use App\Models\Workspaces\Workspace;
use Illuminate\Support\Collection;
use Stripe\StripeClient;
use Throwable;

/**
 * The `card_fingerprint` fraud check: does the referred workspace pay with
 * a card the referrer has also used? Stripe gives the same card the same
 * fingerprint across customers, so a match means one person referred
 * themselves. Razorpay exposes no card fingerprint, so only Stripe
 * customers are compared. Any Stripe error counts as "no match" (a failed lookup must
 * never cost an honest referrer their reward) and is reported.
 */
class PaymentFingerprintChecker
{
    public function sharesCardWithReferrer(Referral $referral): bool
    {
        try {
            $referred = $referral->referredWorkspace;

            if ($referred === null || ! $referred->hasBillingCustomer(PaymentGateway::Stripe) || $referral->referrer === null) {
                return false;
            }

            $referredFingerprints = $this->fingerprints($referred);

            if ($referredFingerprints->isEmpty()) {
                return false;
            }

            return $referral->referrer->ownedWorkspaces()
                ->whereHas('billingCustomers', fn ($query) => $query->where('gateway', PaymentGateway::Stripe))
                ->whereKeyNot($referred->id)
                ->get()
                ->contains(fn (Workspace $workspace): bool => $this->fingerprints($workspace)->intersect($referredFingerprints)->isNotEmpty());
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * @return Collection<int, covariant string>
     */
    protected function fingerprints(Workspace $workspace): Collection
    {
        $customerId = $workspace->billingCustomerId(PaymentGateway::Stripe);

        if ($customerId === null) {
            return collect();
        }

        return collect(app(StripeClient::class)->customers->allPaymentMethods($customerId, ['type' => 'card', 'limit' => 100])->data)
            ->map(fn ($paymentMethod): ?string => $paymentMethod->card->fingerprint ?? null)
            ->filter()
            ->values();
    }
}
