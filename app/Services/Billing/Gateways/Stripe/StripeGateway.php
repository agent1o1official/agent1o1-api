<?php

namespace App\Services\Billing\Gateways\Stripe;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Contracts\PaymentGatewayDriver;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\GatewayCapabilities;
use App\Services\Billing\Gateways\Data\InvoiceData;
use App\Services\Billing\Gateways\Data\OneTimeCheckout;
use App\Services\Billing\Gateways\Data\SubscriptionCheckout;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Invoice as StripeInvoice;
use Stripe\StripeClient;
use Stripe\Subscription as StripeSubscription;

/**
 * Stripe, called directly through `stripe/stripe-php`. Checkout is Stripe's
 * hosted Checkout page; the subscription it creates is mirrored locally by
 * `StripeWebhookHandler`, never by this class guessing at the outcome.
 */
class StripeGateway implements PaymentGatewayDriver
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly StripeCustomers $customers,
        private readonly StripeSubscriptionMapper $mapper,
    ) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Stripe;
    }

    public function isConfigured(): bool
    {
        return filled(config('payments.gateways.stripe.secret'));
    }

    public function capabilities(): GatewayCapabilities
    {
        return new GatewayCapabilities(
            billingPortal: true,
            resume: true,
            swapPreview: true,
            retentionDiscount: true,
            promotionCodes: true,
        );
    }

    public function checkoutSubscription(SubscriptionCheckout $checkout): CheckoutSession
    {
        $metadata = [
            'workspace_id' => (string) $checkout->workspace->id,
            'plan_id' => (string) $checkout->plan->id,
            'interval' => $checkout->interval->value,
            'type' => Subscription::DEFAULT_TYPE,
        ];

        // `trial_period_days` rather than an absolute `trial_end`: Stripe's
        // Checkout page shows "days free" as time remaining until a fixed
        // timestamp, which always reads a hair short (a 14-day trial shows as
        // "13 days free"). A relative length starts when the customer
        // actually completes checkout, so the shown and real trial match.
        $subscriptionData = array_filter([
            'metadata' => $metadata,
            'trial_period_days' => $checkout->trialDays > 0 ? $checkout->trialDays : null,
        ]);

        $session = $this->call(fn () => $this->stripe->checkout->sessions->create(array_filter([
            'mode' => 'subscription',
            'customer' => $this->customers->createOrGet($checkout->workspace),
            'line_items' => [['price' => $checkout->plan->gatewayPriceId(PaymentGateway::Stripe, $checkout->interval), 'quantity' => 1]],
            'subscription_data' => $subscriptionData,
            'metadata' => $metadata,
            'client_reference_id' => (string) $checkout->workspace->id,
            'allow_promotion_codes' => $checkout->allowPromotionCodes ?: null,
            'success_url' => $checkout->successUrl,
            'cancel_url' => $checkout->cancelUrl,
        ])));

        return CheckoutSession::redirect(PaymentGateway::Stripe, $session->id, (string) $session->url);
    }

    public function checkoutOneTime(OneTimeCheckout $checkout): CheckoutSession
    {
        $metadata = $checkout->metadata();

        $lineItem = $checkout->gatewayPriceId !== null
            ? ['price' => $checkout->gatewayPriceId, 'quantity' => 1]
            : ['quantity' => 1, 'price_data' => [
                'currency' => (string) config('payments.currency'),
                'unit_amount' => $checkout->amountCents,
                'product_data' => ['name' => $checkout->description],
            ]];

        // The invoice carries the same metadata as the session, so the
        // invoice webhook can tell a one-off purchase from a renewal.
        $session = $this->call(fn () => $this->stripe->checkout->sessions->create(array_filter([
            'mode' => 'payment',
            'customer' => $this->customers->createOrGet($checkout->workspace),
            'line_items' => [$lineItem],
            'invoice_creation' => ['enabled' => true, 'invoice_data' => ['metadata' => $metadata]],
            'payment_intent_data' => ['metadata' => $metadata],
            'metadata' => $metadata,
            'client_reference_id' => (string) $checkout->workspace->id,
            'allow_promotion_codes' => $checkout->allowPromotionCodes ?: null,
            'success_url' => $checkout->successUrl,
            'cancel_url' => $checkout->cancelUrl,
        ])));

        return CheckoutSession::redirect(PaymentGateway::Stripe, $session->id, (string) $session->url);
    }

    /**
     * Swaps the subscription's single price in place. A running trial is
     * kept rather than cut short, and an incomplete payment is allowed so a
     * declined proration shows up as `past_due` through the webhook instead
     * of failing the request.
     */
    public function swap(Subscription $subscription, Plan $plan, BillingInterval $interval): Subscription
    {
        $remote = $this->retrieve($subscription);

        $updated = $this->call(fn () => $this->stripe->subscriptions->update($subscription->gateway_id, [
            'items' => [['id' => $remote->items->data[0]->id, 'price' => $plan->gatewayPriceId(PaymentGateway::Stripe, $interval)]],
            'proration_behavior' => 'create_prorations',
            'payment_behavior' => 'allow_incomplete',
            'cancel_at_period_end' => false,
            'trial_end' => $subscription->onTrial() ? $subscription->trial_ends_at->getTimestamp() : 'now',
            'metadata' => ['plan_id' => (string) $plan->id, 'interval' => $interval->value],
        ]));

        return $this->mirror($subscription, $updated, ['plan_id' => $plan->id, 'interval' => $interval]);
    }

    public function previewSwap(Subscription $subscription, Plan $plan, BillingInterval $interval): ?InvoiceData
    {
        $remote = $this->retrieve($subscription);

        $invoice = $this->call(fn () => $this->stripe->invoices->createPreview([
            'customer' => $subscription->gateway_customer_id ?? $this->customers->idFor($subscription->workspace),
            'subscription' => $subscription->gateway_id,
            'subscription_details' => [
                'items' => [['id' => $remote->items->data[0]->id, 'price' => $plan->gatewayPriceId(PaymentGateway::Stripe, $interval)]],
                'proration_behavior' => 'create_prorations',
            ],
        ]));

        return $this->invoiceData($invoice);
    }

    /**
     * Ends with the paid period, or with the trial for a subscription still
     * on one, exactly where Stripe will stop it.
     */
    public function cancel(Subscription $subscription): Subscription
    {
        $updated = $this->call(fn () => $this->stripe->subscriptions->update($subscription->gateway_id, [
            'cancel_at_period_end' => true,
        ]));

        $this->mirror($subscription, $updated);

        if ($subscription->ends_at === null) {
            $subscription->forceFill([
                'ends_at' => $subscription->onTrial() ? $subscription->trial_ends_at : ($subscription->current_period_ends_at ?? now()),
            ])->save();
        }

        return $subscription;
    }

    public function resume(Subscription $subscription): Subscription
    {
        $updated = $this->call(fn () => $this->stripe->subscriptions->update($subscription->gateway_id, [
            'cancel_at_period_end' => false,
            'trial_end' => $subscription->onTrial() ? $subscription->trial_ends_at->getTimestamp() : 'now',
        ]));

        return $this->mirror($subscription, $updated);
    }

    public function endTrial(Subscription $subscription): void
    {
        $updated = $this->call(fn () => $this->stripe->subscriptions->update($subscription->gateway_id, [
            'trial_end' => 'now',
        ]));

        $this->mirror($subscription, $updated);
    }

    public function syncSubscription(Subscription $subscription): Subscription
    {
        return $this->mirror($subscription, $this->retrieve($subscription));
    }

    /**
     * Stripe's list API is cursor based with no total, so this walks it the
     * same way: `starting_after` forward, `ending_before` back. One extra
     * invoice is fetched to learn whether another page exists.
     *
     * @return CursorPaginator<int, InvoiceData>
     */
    public function invoices(Workspace $workspace, int $perPage, ?string $cursor): CursorPaginator
    {
        $decoded = Cursor::fromEncoded($cursor);
        $options = ['path' => Paginator::resolveCurrentPath(), 'cursorName' => 'cursor', 'parameters' => ['cursor']];
        $customerId = $this->customers->idFor($workspace);

        if ($customerId === null) {
            return new CursorPaginator([], $perPage, $decoded, $options);
        }

        $query = ['customer' => $customerId, 'limit' => $perPage + 1];

        if ($decoded !== null) {
            $query[$decoded->pointsToNextItems() ? 'starting_after' : 'ending_before'] = $decoded->parameter('cursor');
        }

        $invoices = $this->call(fn () => $this->stripe->invoices->all($query));

        $items = array_map(fn (StripeInvoice $invoice): InvoiceData => $this->invoiceData($invoice), $invoices->data);

        // Stripe lists newest first in both directions; the paginator wants a
        // backwards page nearest-first, and reverses it back itself.
        if ($decoded?->pointsToPreviousItems()) {
            $items = array_reverse($items);
        }

        return new CursorPaginator($items, $perPage, $decoded, $options);
    }

    public function upcomingInvoice(Workspace $workspace): ?InvoiceData
    {
        $customerId = $this->customers->idFor($workspace);

        if ($customerId === null) {
            return null;
        }

        $subscription = $workspace->subscription();
        $live = $subscription?->gateway === PaymentGateway::Stripe && $subscription->valid();

        try {
            return $this->invoiceData($this->stripe->invoices->createPreview(array_filter([
                'customer' => $customerId,
                'subscription' => $live ? $subscription->gateway_id : null,
            ])));
        } catch (InvalidRequestException) {
            // Nothing will be billed again (a subscription ending at period end).
            return null;
        } catch (ApiErrorException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Stripe, $exception->getMessage(), $exception->getHttpStatus(), $exception);
        }
    }

    /**
     * An invoice belonging to another customer is reported as missing, not
     * forbidden, so the endpoint never confirms someone else's invoice id.
     */
    public function findInvoice(Workspace $workspace, string $invoiceId): ?InvoiceData
    {
        $customerId = $this->customers->idFor($workspace);

        if ($customerId === null) {
            return null;
        }

        try {
            $invoice = $this->stripe->invoices->retrieve($invoiceId);
        } catch (InvalidRequestException) {
            return null;
        } catch (ApiErrorException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Stripe, $exception->getMessage(), $exception->getHttpStatus(), $exception);
        }

        $owner = is_string($invoice->customer) ? $invoice->customer : $invoice->customer?->id;

        return $owner === $customerId ? $this->invoiceData($invoice) : null;
    }

    public function billingPortalUrl(Workspace $workspace, string $returnUrl): string
    {
        $session = $this->call(fn () => $this->stripe->billingPortal->sessions->create([
            'customer' => $this->customers->createOrGet($workspace),
            'return_url' => $returnUrl,
        ]));

        return (string) $session->url;
    }

    /**
     * Copies Stripe's view of the subscription onto the local row.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function mirror(Subscription $subscription, StripeSubscription $remote, array $overrides = []): Subscription
    {
        $attributes = $this->mapper->attributes($remote->toArray());

        unset($attributes['gateway'], $attributes['gateway_id']);

        // Keep what the response left out (an API answer need not carry every
        // field); only the scheduled end may legitimately turn null, when a
        // cancellation is undone.
        $attributes = array_filter(
            $attributes,
            fn (mixed $value, string $key): bool => $value !== null || $key === 'ends_at',
            ARRAY_FILTER_USE_BOTH,
        );

        $subscription->forceFill([...$attributes, ...$overrides])->save();

        return $subscription;
    }

    private function retrieve(Subscription $subscription): StripeSubscription
    {
        return $this->call(fn () => $this->stripe->subscriptions->retrieve($subscription->gateway_id));
    }

    /**
     * Wraps a Stripe call so every failure reaches the caller as one
     * exception type, carrying Stripe's own message.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $call
     * @return TResult
     */
    private function call(Closure $call): mixed
    {
        try {
            return $call();
        } catch (ApiErrorException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Stripe, $exception->getMessage(), $exception->getHttpStatus(), $exception);
        }
    }

    private function invoiceData(StripeInvoice $invoice): InvoiceData
    {
        $total = (int) ($invoice->total ?? 0);
        $taxFromAmounts = array_sum(array_map(
            fn ($tax): int => (int) ($tax->amount ?? 0),
            $invoice->total_taxes ?? [],
        ));
        $tax = $taxFromAmounts > 0 ? $taxFromAmounts : max(0, $total - (int) ($invoice->total_excluding_tax ?? $total));

        return new InvoiceData(
            gateway: PaymentGateway::Stripe,
            id: (string) ($invoice->id ?? 'upcoming'),
            number: $invoice->number ?? null,
            status: (string) ($invoice->status ?? 'draft'),
            currency: (string) ($invoice->currency ?? config('payments.currency')),
            description: ($invoice->description ?? null) ?: ($invoice->lines->data[0]->description ?? null),
            total: $total,
            subtotal: (int) ($invoice->subtotal ?? $total),
            tax: $tax,
            amountDue: (int) ($invoice->amount_due ?? 0),
            date: CarbonImmutable::createFromTimestampUTC((int) ($invoice->created ?? $invoice->period_end ?? time())),
            dueDate: isset($invoice->due_date) ? CarbonImmutable::createFromTimestampUTC((int) $invoice->due_date) : null,
            hostedUrl: $invoice->hosted_invoice_url ?? null,
            pdfUrl: $invoice->invoice_pdf ?? null,
            cursor: $invoice->id ?? null,
        );
    }
}
