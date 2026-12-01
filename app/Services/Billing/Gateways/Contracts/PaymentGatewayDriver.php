<?php

namespace App\Services\Billing\Gateways\Contracts;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\GatewayCapabilities;
use App\Services\Billing\Gateways\Data\InvoiceData;
use App\Services\Billing\Gateways\Data\OneTimeCheckout;
use App\Services\Billing\Gateways\Data\SubscriptionCheckout;
use Illuminate\Pagination\CursorPaginator;

/**
 * One payment processor. Drivers translate between the app's billing model
 * and the processor's API; they never decide entitlement and never write
 * business state beyond the subscription row they were asked to change.
 * Everything a webhook reports flows through `BillingEventProcessor` instead.
 *
 * Every method that talks to the processor throws
 * `PaymentGatewayException` when the processor refuses or is unreachable.
 */
interface PaymentGatewayDriver
{
    public function gateway(): PaymentGateway;

    /**
     * Whether the keys needed to call the processor are present. A
     * configured driver keeps serving existing customers even while new
     * payments on it are switched off.
     */
    public function isConfigured(): bool;

    public function capabilities(): GatewayCapabilities;

    public function checkoutSubscription(SubscriptionCheckout $checkout): CheckoutSession;

    public function checkoutOneTime(OneTimeCheckout $checkout): CheckoutSession;

    /**
     * Moves a live subscription onto another plan or interval, then mirrors
     * the processor's answer onto the local row.
     */
    public function swap(Subscription $subscription, Plan $plan, BillingInterval $interval): Subscription;

    /**
     * The invoice a swap would produce, or null when the processor cannot
     * preview one (see `GatewayCapabilities::$swapPreview`).
     */
    public function previewSwap(Subscription $subscription, Plan $plan, BillingInterval $interval): ?InvoiceData;

    /**
     * Schedules the subscription to end with its paid period.
     */
    public function cancel(Subscription $subscription): Subscription;

    /**
     * Undoes a scheduled cancellation while the paid period is still running.
     */
    public function resume(Subscription $subscription): Subscription;

    /**
     * Ends a trial now so the first full charge is taken immediately.
     */
    public function endTrial(Subscription $subscription): void;

    /**
     * Re-reads the subscription from the processor and mirrors it locally:
     * the backstop for a missed webhook.
     */
    public function syncSubscription(Subscription $subscription): Subscription;

    /**
     * @return CursorPaginator<int, InvoiceData>
     */
    public function invoices(Workspace $workspace, int $perPage, ?string $cursor): CursorPaginator;

    public function upcomingInvoice(Workspace $workspace): ?InvoiceData;

    /**
     * Null when the invoice does not exist or belongs to someone else.
     */
    public function findInvoice(Workspace $workspace, string $invoiceId): ?InvoiceData;

    /**
     * A one-time link to the processor's self-service billing page.
     */
    public function billingPortalUrl(Workspace $workspace, string $returnUrl): string;
}
