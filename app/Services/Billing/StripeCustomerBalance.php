<?php

namespace App\Services\Billing;

use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Stripe\StripeCustomers;
use Stripe\StripeClient;

/**
 * Credits or debits a workspace's Stripe customer balance: money off (or
 * onto) its next invoice, never a payout. Wrapped so the referral program's
 * `StripeBalanceRewardHandler` can be exercised without calling Stripe.
 */
class StripeCustomerBalance
{
    /**
     * With an `$operationKey`, the call is safe to repeat: the key is stored
     * on the balance transaction, and an earlier transaction carrying it is
     * returned instead of applying the amount a second time: covering a
     * crash after Stripe accepted the call but before the caller recorded it.
     *
     * @return string The Stripe customer balance transaction id.
     */
    public function credit(Workspace $workspace, int $amountCents, string $description, ?string $operationKey = null): string
    {
        return $this->apply($workspace, -$amountCents, $description, $operationKey);
    }

    /**
     * @return string The Stripe customer balance transaction id.
     */
    public function debit(Workspace $workspace, int $amountCents, string $description, ?string $operationKey = null): string
    {
        return $this->apply($workspace, $amountCents, $description, $operationKey);
    }

    private function apply(Workspace $workspace, int $signedAmountCents, string $description, ?string $operationKey): string
    {
        $customerId = app(StripeCustomers::class)->createOrGet($workspace);
        $stripe = app(StripeClient::class);

        if ($operationKey !== null) {
            $existing = collect($stripe->customers->allBalanceTransactions($customerId, ['limit' => 100])->data)
                ->first(fn ($transaction): bool => ($transaction->metadata['operation_key'] ?? null) === $operationKey);

            if ($existing !== null) {
                return $existing->id;
            }
        }

        return $stripe->customers->createBalanceTransaction($customerId, array_filter([
            'amount' => $signedAmountCents,
            'currency' => (string) config('payments.currency'),
            'description' => $description,
            'metadata' => $operationKey !== null ? ['operation_key' => $operationKey] : null,
        ]))->id;
    }
}
