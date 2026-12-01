<?php

namespace App\Services\Billing\Webhooks\Handlers;

use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Services\Billing\Gateways\Data\PaymentCard;
use App\Services\Billing\Gateways\Razorpay\RazorpaySignature;
use App\Services\Billing\Gateways\Razorpay\RazorpaySubscriptionMapper;
use App\Services\Billing\Webhooks\Contracts\WebhookHandler;
use App\Services\Billing\Webhooks\Events\BillingEvent;
use App\Services\Billing\Webhooks\Events\OneTimePaymentSucceeded;
use App\Services\Billing\Webhooks\Events\PaymentDisputed;
use App\Services\Billing\Webhooks\Events\PaymentRefunded;
use App\Services\Billing\Webhooks\Events\SubscriptionChanged;
use App\Services\Billing\Webhooks\Events\SubscriptionEnded;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentFailed;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentSucceeded;
use App\Services\Billing\Webhooks\WebhookDelivery;
use Illuminate\Http\Request;

/**
 * Razorpay's webhooks (https://razorpay.com/docs/webhooks), signed with
 * `X-Razorpay-Signature` over the raw body and identified by
 * `X-Razorpay-Event-Id`. The webhook in the Razorpay dashboard must send
 * at least the events listed in `EVENTS`.
 */
class RazorpayWebhookHandler implements WebhookHandler
{
    /**
     * @var list<string>
     */
    public const array EVENTS = [
        'subscription.authenticated',
        'subscription.activated',
        'subscription.charged',
        'subscription.pending',
        'subscription.halted',
        'subscription.paused',
        'subscription.resumed',
        'subscription.updated',
        'subscription.cancelled',
        'subscription.completed',
        'order.paid',
        'refund.processed',
        'payment.dispute.created',
    ];

    public function __construct(
        private readonly RazorpaySubscriptionMapper $subscriptions,
        private readonly RazorpaySignature $signature,
    ) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Razorpay;
    }

    public function isConfigured(): bool
    {
        return filled(config('payments.gateways.razorpay.webhook_secret'));
    }

    public function hasValidSignature(Request $request): bool
    {
        return $this->signature->validWebhook($request->getContent(), (string) $request->header('X-Razorpay-Signature'));
    }

    /**
     * Razorpay puts the event id in a header, not the body. A delivery
     * without one (a hand-made test) is keyed by a hash of its body, so a
     * byte-identical redelivery is still recognised.
     */
    public function delivery(Request $request): ?WebhookDelivery
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['event'] ?? null)) {
            return null;
        }

        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: 'body_'.sha1($request->getContent()));

        return new WebhookDelivery(PaymentGateway::Razorpay, $eventId, $payload['event'], $payload);
    }

    public function events(array $payload): array
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        $payment = $payload['payload']['payment']['entity'] ?? null;

        return match ($payload['event'] ?? null) {
            'subscription.authenticated',
            'subscription.activated',
            'subscription.paused',
            'subscription.resumed',
            'subscription.updated',
            'subscription.halted' => is_array($subscription) ? [$this->subscriptionChanged($subscription, $payment)] : [],
            'subscription.charged' => is_array($subscription) ? [
                $this->subscriptionChanged($subscription, $payment),
                ...$this->subscriptionCharged($subscription, $payment),
            ] : [],
            'subscription.pending' => is_array($subscription) ? [
                $this->subscriptionChanged($subscription, $payment),
                new SubscriptionPaymentFailed(
                    PaymentGateway::Razorpay,
                    (string) $subscription['id'],
                    $subscription['customer_id'] ?? null,
                    is_array($payment) ? ($payment['invoice_id'] ?? null) : null,
                    null,
                    null,
                ),
            ] : [],
            'subscription.cancelled', 'subscription.completed' => is_array($subscription) ? [new SubscriptionEnded(
                PaymentGateway::Razorpay,
                $this->subscriptions->attributes($subscription),
                $subscription['notes']['workspace_id'] ?? null,
            )] : [],
            'order.paid' => $this->orderPaid($payload['payload']['order']['entity'] ?? null, $payment),
            'refund.processed' => $this->refunded($payload['payload']['refund']['entity'] ?? null, $payment),
            'payment.dispute.created' => isset($payload['payload']['dispute']['entity']['payment_id'])
                ? [new PaymentDisputed(PaymentGateway::Razorpay, (string) $payload['payload']['dispute']['entity']['payment_id'])]
                : [],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $subscription
     * @param  array<string, mixed>|null  $payment
     */
    private function subscriptionChanged(array $subscription, ?array $payment): SubscriptionChanged
    {
        return new SubscriptionChanged(
            PaymentGateway::Razorpay,
            $this->subscriptions->attributes($subscription),
            $subscription['notes']['workspace_id'] ?? null,
            // Razorpay exposes no card fingerprint, only its type, so the
            // trial check can refuse prepaid cards but not spot a reused one.
            is_array($payment['card'] ?? null) ? new PaymentCard(null, $payment['card']['type'] ?? null) : null,
        );
    }

    /**
     * @param  array<string, mixed>  $subscription
     * @param  array<string, mixed>|null  $payment
     * @return list<BillingEvent>
     */
    private function subscriptionCharged(array $subscription, ?array $payment): array
    {
        if (! is_array($payment) || ! isset($payment['id'])) {
            return [];
        }

        return [new SubscriptionPaymentSucceeded(
            gateway: PaymentGateway::Razorpay,
            subscriptionId: (string) $subscription['id'],
            customerId: $subscription['customer_id'] ?? $payment['customer_id'] ?? null,
            reference: (string) ($payment['invoice_id'] ?? $payment['id']),
            paymentReference: (string) $payment['id'],
            amountCents: max(0, (int) ($payment['amount'] ?? 0)),
            currency: strtolower((string) ($payment['currency'] ?? config('payments.currency'))),
            isRenewal: (int) ($subscription['paid_count'] ?? 1) > 1,
            priceReference: $subscription['plan_id'] ?? null,
            workspaceId: $subscription['notes']['workspace_id'] ?? null,
        )];
    }

    /**
     * Our one-off orders carry the purchase they pay for in `notes`.
     *
     * @param  array<string, mixed>|null  $order
     * @param  array<string, mixed>|null  $payment
     * @return list<BillingEvent>
     */
    private function orderPaid(mixed $order, ?array $payment): array
    {
        if (! is_array($order)) {
            return [];
        }

        $notes = is_array($order['notes'] ?? null) ? $order['notes'] : [];
        $purchase = OneTimePurchase::tryFrom((string) ($notes['type'] ?? ''));
        $purchaseId = $purchase !== null ? ($notes['purchase_id'] ?? $notes[$purchase->idKey()] ?? null) : null;

        if ($purchase === null || $purchaseId === null) {
            return [];
        }

        return [new OneTimePaymentSucceeded(
            gateway: PaymentGateway::Razorpay,
            purchase: $purchase,
            purchaseId: (string) $purchaseId,
            paymentReference: $payment['id'] ?? null,
            checkoutReference: $order['id'] ?? null,
            amountCents: max(0, (int) ($order['amount_paid'] ?? $payment['amount'] ?? 0)),
            currency: strtolower((string) ($order['currency'] ?? config('payments.currency'))),
            customerId: $payment['customer_id'] ?? null,
        )];
    }

    /**
     * @param  array<string, mixed>|null  $refund
     * @param  array<string, mixed>|null  $payment
     * @return list<BillingEvent>
     */
    private function refunded(mixed $refund, ?array $payment): array
    {
        $paymentId = is_array($refund) ? ($refund['payment_id'] ?? null) : null;
        $paymentId ??= $payment['id'] ?? null;

        if ($paymentId === null) {
            return [];
        }

        $fullyRefunded = ($payment['refund_status'] ?? null) === 'full'
            || (isset($payment['amount'], $payment['amount_refunded']) && (int) $payment['amount_refunded'] >= (int) $payment['amount']);

        return [new PaymentRefunded(PaymentGateway::Razorpay, (string) $paymentId, $fullyRefunded)];
    }
}
