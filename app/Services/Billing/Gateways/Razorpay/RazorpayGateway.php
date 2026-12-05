<?php

namespace App\Services\Billing\Gateways\Razorpay;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Exceptions\Billing\UnsupportedGatewayOperationException;
use App\Models\Billing\BillingCustomer;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Contracts\PaymentGatewayDriver;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\GatewayCapabilities;
use App\Services\Billing\Gateways\Data\InvoiceData;
use App\Services\Billing\Gateways\Data\OneTimeCheckout;
use App\Services\Billing\Gateways\Data\SubscriptionCheckout;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;

/**
 * Razorpay, called through its REST API. Checkout is Razorpay's embedded
 * modal (checkout.js): this driver creates the subscription or order, and
 * the frontend opens the modal with the options returned here. Payment is
 * confirmed by the `subscription.*` / `order.paid` webhooks, which
 * `RazorpayWebhookHandler` turns into billing events.
 *
 * Gaps against Stripe, advertised through `capabilities()` so the frontend
 * hides them: no hosted billing portal, no undoing a scheduled
 * cancellation, no prorated swap preview, no promotion codes at checkout.
 */
class RazorpayGateway implements PaymentGatewayDriver
{
    public function __construct(
        private readonly RazorpayClient $client,
        private readonly RazorpaySubscriptionMapper $mapper,
    ) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Razorpay;
    }

    public function isConfigured(): bool
    {
        return filled(config('payments.gateways.razorpay.key_id'))
            && filled(config('payments.gateways.razorpay.key_secret'));
    }

    public function capabilities(): GatewayCapabilities
    {
        return new GatewayCapabilities(
            billingPortal: false,
            resume: false,
            swapPreview: false,
            retentionDiscount: false,
            promotionCodes: false,
        );
    }

    /**
     * Creates the Razorpay subscription and records it locally as
     * `incomplete`, so the webhooks and the checkout confirmation can tie it
     * back to the workspace. A trial is a delayed first charge (`start_at`):
     * the customer authorises the mandate now and pays when it ends.
     *
     * An abandoned earlier attempt for the same plan and interval is reused
     * rather than piling up unpaid subscriptions at Razorpay; one for a
     * different choice is cancelled first.
     */
    public function checkoutSubscription(SubscriptionCheckout $checkout): CheckoutSession
    {
        $razorpayPlanId = (string) $checkout->plan->gatewayPriceId(PaymentGateway::Razorpay, $checkout->interval);
        $pending = $this->pendingCheckout($checkout->workspace);

        if ($pending !== null && $pending->gateway_price === $razorpayPlanId) {
            return $this->subscriptionModal($pending->gateway_id, $checkout->plan, $checkout->interval, $checkout->buyer, $checkout->workspace);
        }

        if ($pending !== null) {
            $this->abandon($pending);
        }

        $notes = [
            'workspace_id' => (string) $checkout->workspace->id,
            'plan_id' => (string) $checkout->plan->id,
            'interval' => $checkout->interval->value,
            'type' => Subscription::DEFAULT_TYPE,
        ];

        $entity = $this->client->post('subscriptions', array_filter([
            'plan_id' => $razorpayPlanId,
            'total_count' => (int) config("payments.gateways.razorpay.total_count.{$checkout->interval->value}", 120),
            'quantity' => 1,
            'customer_notify' => 1,
            'start_at' => $checkout->trialDays > 0 ? now()->addDays($checkout->trialDays)->getTimestamp() : null,
            'notes' => $notes,
        ]));

        $attributes = $this->mapper->attributes($entity);

        Subscription::query()->create([
            ...$attributes,
            'workspace_id' => $checkout->workspace->id,
            'plan_id' => $checkout->plan->id,
            'interval' => $checkout->interval,
            'type' => Subscription::DEFAULT_TYPE,
            'status' => SubscriptionStatus::Incomplete,
            'trial_ends_at' => null,
        ]);

        return $this->subscriptionModal((string) $entity['id'], $checkout->plan, $checkout->interval, $checkout->buyer, $checkout->workspace);
    }

    public function checkoutOneTime(OneTimeCheckout $checkout): CheckoutSession
    {
        $currency = strtoupper((string) config('payments.currency'));

        $order = $this->client->post('orders', [
            'amount' => $checkout->amountCents,
            'currency' => $currency,
            'receipt' => Str::limit($checkout->purchase->value.':'.$checkout->purchaseId, 40, ''),
            'notes' => $checkout->metadata(),
        ]);

        return CheckoutSession::modal(PaymentGateway::Razorpay, (string) $order['id'], [
            ...$this->baseModalOptions($checkout->buyer, $checkout->workspace, $checkout->description),
            'order_id' => (string) $order['id'],
            'amount' => $checkout->amountCents,
            'currency' => $currency,
            'notes' => $checkout->metadata(),
        ]);
    }

    /**
     * Razorpay applies the new plan immediately and bills the difference on
     * the next charge. Its API only allows this for card-mandated
     * subscriptions; a UPI or eMandate subscription is refused by Razorpay
     * and the refusal is passed on as-is.
     */
    public function swap(Subscription $subscription, Plan $plan, BillingInterval $interval): Subscription
    {
        $entity = $this->client->patch("subscriptions/{$subscription->gateway_id}", [
            'plan_id' => $plan->gatewayPriceId(PaymentGateway::Razorpay, $interval),
            'quantity' => 1,
            'schedule_change_to' => 'now',
        ]);

        return $this->mirror($subscription, $entity, ['plan_id' => $plan->id, 'interval' => $interval]);
    }

    public function previewSwap(Subscription $subscription, Plan $plan, BillingInterval $interval): ?InvoiceData
    {
        return null;
    }

    /**
     * A paid subscription is cancelled at the end of its cycle, so the
     * customer keeps what they paid for. One still in its trial has taken no
     * money yet and is cancelled outright.
     */
    public function cancel(Subscription $subscription): Subscription
    {
        $atCycleEnd = $subscription->status !== SubscriptionStatus::Trialing;

        $entity = $this->client->post("subscriptions/{$subscription->gateway_id}/cancel", [
            'cancel_at_cycle_end' => $atCycleEnd ? 1 : 0,
        ]);

        return $this->mirror($subscription, $entity, [], cancelAtCycleEnd: $atCycleEnd);
    }

    public function resume(Subscription $subscription): Subscription
    {
        throw new UnsupportedGatewayOperationException(PaymentGateway::Razorpay, 'undoing a scheduled cancellation');
    }

    public function endTrial(Subscription $subscription): void
    {
        throw new UnsupportedGatewayOperationException(PaymentGateway::Razorpay, 'ending a trial early');
    }

    public function syncSubscription(Subscription $subscription): Subscription
    {
        $entity = $this->client->get("subscriptions/{$subscription->gateway_id}");

        return $this->mirror($subscription, $entity, [], cancelAtCycleEnd: $subscription->onGracePeriod());
    }

    /**
     * Razorpay pages by `skip`/`count`, so the cursor carries the offset.
     *
     * @return CursorPaginator<int, InvoiceData>
     */
    public function invoices(Workspace $workspace, int $perPage, ?string $cursor): CursorPaginator
    {
        $decoded = Cursor::fromEncoded($cursor);
        $options = ['path' => Paginator::resolveCurrentPath(), 'cursorName' => 'cursor', 'parameters' => ['cursor']];
        $filter = $this->invoiceFilter($workspace);

        if ($filter === null) {
            return new CursorPaginator([], $perPage, $decoded, $options);
        }

        $position = $decoded !== null ? (int) $decoded->parameter('cursor') : -1;

        if ($decoded === null || $decoded->pointsToNextItems()) {
            $skip = $position + 1;
            $count = $perPage + 1;
        } else {
            $skip = max(0, $position - $perPage - 1);
            $count = $position - $skip;
        }

        $response = $count > 0 ? $this->client->get('invoices', [...$filter, 'skip' => $skip, 'count' => $count]) : ['items' => []];

        $items = [];

        foreach (array_values($response['items'] ?? []) as $index => $invoice) {
            $items[] = $this->invoiceData($invoice, (string) ($skip + $index));
        }

        if ($decoded?->pointsToPreviousItems()) {
            $items = array_reverse($items);
        }

        return new CursorPaginator($items, $perPage, $decoded, $options);
    }

    /**
     * Razorpay has no invoice preview, so the next charge is projected from
     * the subscription itself: its plan's price, due at the cycle end.
     */
    public function upcomingInvoice(Workspace $workspace): ?InvoiceData
    {
        $subscription = $workspace->subscription();

        if ($subscription?->gateway !== PaymentGateway::Razorpay || ! $subscription->valid() || $subscription->canceled()) {
            return null;
        }

        $amount = $subscription->plan !== null && $subscription->interval !== null
            ? $subscription->plan->priceFor($subscription->interval)
            : 0;
        $due = $subscription->onTrial() ? $subscription->trial_ends_at : $subscription->current_period_ends_at;

        if ($amount <= 0 || $due === null) {
            return null;
        }

        return new InvoiceData(
            gateway: PaymentGateway::Razorpay,
            id: 'upcoming',
            number: null,
            status: 'draft',
            currency: (string) config('payments.currency'),
            description: trim(($subscription->plan?->name ?? 'Subscription').' '.($subscription->interval?->label() ?? '')),
            total: $amount,
            subtotal: $amount,
            tax: 0,
            amountDue: $amount,
            date: CarbonImmutable::parse($due),
            dueDate: CarbonImmutable::parse($due),
            hostedUrl: null,
            pdfUrl: null,
        );
    }

    public function findInvoice(Workspace $workspace, string $invoiceId): ?InvoiceData
    {
        $invoice = $this->client->find('invoices/'.rawurlencode($invoiceId));

        if ($invoice === null || ! $this->belongsTo($workspace, $invoice)) {
            return null;
        }

        return $this->invoiceData($invoice);
    }

    public function billingPortalUrl(Workspace $workspace, string $returnUrl): string
    {
        throw new UnsupportedGatewayOperationException(PaymentGateway::Razorpay, 'a billing portal');
    }

    /**
     * Adds a one-off charge to a subscription's next invoice: how overage is
     * collected from a Razorpay subscriber, since Razorpay cannot charge a
     * saved mandate outside its cycle. Returns the add-on id.
     */
    public function addOn(Subscription $subscription, string $name, int $amountCents, string $description = ''): string
    {
        $addOn = $this->client->post("subscriptions/{$subscription->gateway_id}/addons", [
            'item' => array_filter([
                'name' => Str::limit($name, 100, ''),
                'amount' => $amountCents,
                'currency' => strtoupper((string) config('payments.currency')),
                'description' => $description !== '' ? Str::limit($description, 200, '') : null,
            ]),
            'quantity' => 1,
        ]);

        return (string) $addOn['id'];
    }

    /**
     * Records the Razorpay customer a payment or subscription reported for
     * the workspace, unless it already has one.
     */
    public function rememberCustomer(Workspace $workspace, ?string $customerId): void
    {
        if ($customerId === null || $customerId === '') {
            return;
        }

        BillingCustomer::query()->firstOrCreate(
            ['workspace_id' => $workspace->id, 'gateway' => PaymentGateway::Razorpay],
            ['gateway_customer_id' => $customerId],
        );
    }

    /**
     * @param  array<string, mixed>  $entity
     * @param  array<string, mixed>  $overrides
     */
    private function mirror(Subscription $subscription, array $entity, array $overrides = [], bool $cancelAtCycleEnd = false): Subscription
    {
        $attributes = $this->mapper->attributes($entity, $cancelAtCycleEnd);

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

    /**
     * The workspace's latest Razorpay subscription that was created at
     * checkout but never authorised.
     */
    private function pendingCheckout(Workspace $workspace): ?Subscription
    {
        return $workspace->subscriptions()
            ->where('gateway', PaymentGateway::Razorpay)
            ->where('status', SubscriptionStatus::Incomplete)
            ->latest()
            ->first();
    }

    /**
     * Cancels an abandoned checkout's subscription at Razorpay so it can
     * never be authorised later, and retires the local row.
     */
    private function abandon(Subscription $subscription): void
    {
        $this->client->post("subscriptions/{$subscription->gateway_id}/cancel", ['cancel_at_cycle_end' => 0]);

        $subscription->forceFill([
            'status' => SubscriptionStatus::IncompleteExpired,
            'ends_at' => now(),
        ])->save();
    }

    private function subscriptionModal(string $subscriptionId, Plan $plan, BillingInterval $interval, ?User $buyer, Workspace $workspace): CheckoutSession
    {
        return CheckoutSession::modal(PaymentGateway::Razorpay, $subscriptionId, [
            ...$this->baseModalOptions($buyer, $workspace, "{$plan->name} ({$interval->label()})"),
            'subscription_id' => $subscriptionId,
            'notes' => ['workspace_id' => (string) $workspace->id, 'plan_id' => (string) $plan->id],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function baseModalOptions(?User $buyer, Workspace $workspace, string $description): array
    {
        return array_filter([
            'key' => (string) config('payments.gateways.razorpay.key_id'),
            'name' => (string) config('payments.gateways.razorpay.checkout.name'),
            'description' => $description,
            'prefill' => array_filter([
                'name' => $buyer?->name,
                'email' => $buyer?->email ?? $workspace->owner?->email,
            ]),
            'theme' => array_filter(['color' => config('payments.gateways.razorpay.checkout.theme_color')]),
        ], fn (mixed $value): bool => $value !== [] && $value !== null && $value !== '');
    }

    /**
     * How to ask Razorpay for this workspace's invoices: by its customer
     * when known, else by its current subscription.
     *
     * @return array<string, string>|null
     */
    private function invoiceFilter(Workspace $workspace): ?array
    {
        $customerId = $workspace->billingCustomerId(PaymentGateway::Razorpay);

        if ($customerId !== null) {
            return ['customer_id' => $customerId];
        }

        $subscription = $workspace->subscriptions()->where('gateway', PaymentGateway::Razorpay)->latest()->first();

        return $subscription !== null ? ['subscription_id' => $subscription->gateway_id] : null;
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    private function belongsTo(Workspace $workspace, array $invoice): bool
    {
        $customerId = $workspace->billingCustomerId(PaymentGateway::Razorpay);

        if ($customerId !== null && ($invoice['customer_id'] ?? null) === $customerId) {
            return true;
        }

        $subscriptionId = $invoice['subscription_id'] ?? null;

        return $subscriptionId !== null && $workspace->subscriptions()
            ->where('gateway', PaymentGateway::Razorpay)
            ->where('gateway_id', $subscriptionId)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $invoice  A Razorpay `invoice` entity.
     */
    private function invoiceData(array $invoice, ?string $cursor = null): InvoiceData
    {
        $total = (int) ($invoice['amount'] ?? 0);
        $tax = (int) ($invoice['tax_amount'] ?? 0);
        $issued = $invoice['issued_at'] ?? $invoice['date'] ?? $invoice['created_at'] ?? time();

        return new InvoiceData(
            gateway: PaymentGateway::Razorpay,
            id: (string) $invoice['id'],
            number: $invoice['invoice_number'] ?? null,
            status: (string) ($invoice['status'] ?? 'issued'),
            currency: strtolower((string) ($invoice['currency'] ?? config('payments.currency'))),
            description: ($invoice['description'] ?? null) ?: ($invoice['line_items'][0]['name'] ?? null),
            total: $total,
            subtotal: (int) ($invoice['gross_amount'] ?? $total - $tax),
            tax: $tax,
            amountDue: (int) ($invoice['amount_due'] ?? 0),
            date: CarbonImmutable::createFromTimestampUTC((int) $issued),
            dueDate: isset($invoice['expire_by']) && (int) $invoice['expire_by'] > 0 ? CarbonImmutable::createFromTimestampUTC((int) $invoice['expire_by']) : null,
            hostedUrl: $invoice['short_url'] ?? null,
            pdfUrl: null,
            cursor: $cursor,
        );
    }
}
