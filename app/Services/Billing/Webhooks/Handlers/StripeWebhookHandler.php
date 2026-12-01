<?php

namespace App\Services\Billing\Webhooks\Handlers;

use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Services\Billing\Gateways\Stripe\StripeCardLookup;
use App\Services\Billing\Gateways\Stripe\StripeSubscriptionMapper;
use App\Services\Billing\Webhooks\Contracts\WebhookHandler;
use App\Services\Billing\Webhooks\Events\BillingEvent;
use App\Services\Billing\Webhooks\Events\CustomerDeleted;
use App\Services\Billing\Webhooks\Events\OneTimePaymentSucceeded;
use App\Services\Billing\Webhooks\Events\PaymentDisputed;
use App\Services\Billing\Webhooks\Events\PaymentRefunded;
use App\Services\Billing\Webhooks\Events\SubscriptionChanged;
use App\Services\Billing\Webhooks\Events\SubscriptionEnded;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentFailed;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentSucceeded;
use App\Services\Billing\Webhooks\WebhookDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;

/**
 * Stripe's webhooks (https://docs.stripe.com/webhooks), signed with the
 * `Stripe-Signature` header. The endpoint in the Stripe dashboard must send
 * at least the events listed in `EVENTS`.
 */
class StripeWebhookHandler implements WebhookHandler
{
    /**
     * @var list<string>
     */
    public const array EVENTS = [
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'customer.deleted',
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
        'invoice.payment_succeeded',
        'invoice.payment_failed',
        'charge.refunded',
        'charge.dispute.created',
    ];

    public function __construct(
        private readonly StripeSubscriptionMapper $subscriptions,
        private readonly StripeCardLookup $cards,
    ) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Stripe;
    }

    public function isConfigured(): bool
    {
        return filled(config('payments.gateways.stripe.webhook.secret'));
    }

    public function hasValidSignature(Request $request): bool
    {
        try {
            return WebhookSignature::verifyHeader(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('payments.gateways.stripe.webhook.secret'),
                (int) config('payments.gateways.stripe.webhook.tolerance', 300),
            );
        } catch (SignatureVerificationException) {
            return false;
        }
    }

    public function delivery(Request $request): ?WebhookDelivery
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['id'] ?? null)) {
            return null;
        }

        return new WebhookDelivery(PaymentGateway::Stripe, $payload['id'], (string) ($payload['type'] ?? 'unknown'), $payload);
    }

    public function events(array $payload): array
    {
        $object = $payload['data']['object'] ?? [];

        if (! is_array($object)) {
            return [];
        }

        return match ($payload['type'] ?? null) {
            'customer.subscription.created' => [$this->subscriptionChanged($object, isNew: true)],
            'customer.subscription.updated' => [$this->subscriptionChanged($object)],
            'customer.subscription.deleted' => [new SubscriptionEnded(
                PaymentGateway::Stripe,
                $this->subscriptions->attributes([...$object, 'status' => 'canceled']),
                $object['metadata']['workspace_id'] ?? null,
            )],
            'customer.deleted' => isset($object['id']) ? [new CustomerDeleted(PaymentGateway::Stripe, (string) $object['id'])] : [],
            'checkout.session.completed' => ($object['payment_status'] ?? null) === 'unpaid'
                // A delayed payment method (a bank debit) completes the
                // session before the money has moved: fulfilment waits for
                // `checkout.session.async_payment_succeeded`.
                ? []
                : $this->checkoutPaid($object),
            'checkout.session.async_payment_succeeded' => $this->checkoutPaid($object),
            'invoice.payment_succeeded' => $this->invoicePaid($object),
            'invoice.payment_failed' => [new SubscriptionPaymentFailed(
                PaymentGateway::Stripe,
                $this->invoiceSubscriptionId($object),
                $this->id($object['customer'] ?? null),
                $object['id'] ?? null,
                max((int) ($object['attempt_count'] ?? 1), 1),
                is_numeric($object['next_payment_attempt'] ?? null) ? CarbonImmutable::createFromTimestampUTC((int) $object['next_payment_attempt']) : null,
            )],
            'charge.refunded' => isset($object['payment_intent']) ? [new PaymentRefunded(
                PaymentGateway::Stripe,
                (string) $this->id($object['payment_intent']),
                ($object['refunded'] ?? false) === true
                    || (isset($object['amount'], $object['amount_refunded']) && $object['amount_refunded'] >= $object['amount']),
            )] : [],
            'charge.dispute.created' => isset($object['payment_intent'])
                ? [new PaymentDisputed(PaymentGateway::Stripe, (string) $this->id($object['payment_intent']))]
                : [],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function subscriptionChanged(array $object, bool $isNew = false): SubscriptionChanged
    {
        $attributes = $this->subscriptions->attributes($object);

        return new SubscriptionChanged(
            PaymentGateway::Stripe,
            $attributes,
            $object['metadata']['workspace_id'] ?? null,
            // Only a starting trial needs the card, and reading it may cost
            // an API call: skipped for everything else.
            $attributes['status'] === SubscriptionStatus::Trialing ? $this->cards->forSubscription($object) : null,
            $isNew,
        );
    }

    /**
     * Our two one-off (`mode=payment`) Checkout flows: credit packs and
     * lifetime plans. Subscription checkouts land here too, but their
     * subscription events do the work, so only sessions carrying our
     * purchase metadata produce an event.
     *
     * @param  array<string, mixed>  $session
     * @return list<BillingEvent>
     */
    private function checkoutPaid(array $session): array
    {
        $metadata = $session['metadata'] ?? [];
        $purchase = OneTimePurchase::tryFrom((string) ($metadata['type'] ?? ''));
        $purchaseId = $purchase !== null ? ($metadata['purchase_id'] ?? $metadata[$purchase->idKey()] ?? null) : null;

        if ($purchase === null || $purchaseId === null) {
            return [];
        }

        return [new OneTimePaymentSucceeded(
            gateway: PaymentGateway::Stripe,
            purchase: $purchase,
            purchaseId: (string) $purchaseId,
            paymentReference: $this->id($session['payment_intent'] ?? null),
            checkoutReference: $session['id'] ?? null,
            amountCents: max(0, (int) ($session['amount_total'] ?? 0) - (int) ($session['total_details']['amount_tax'] ?? 0)),
            currency: (string) ($session['currency'] ?? config('payments.currency')),
            customerId: $this->id($session['customer'] ?? null),
        )];
    }

    /**
     * A one-off Checkout purchase gets an invoice too, tagged with our
     * purchase metadata. It is neither a renewal nor the end of a dunning
     * cycle, and its checkout event already fulfils it, so it is skipped.
     *
     * @param  array<string, mixed>  $invoice
     * @return list<BillingEvent>
     */
    private function invoicePaid(array $invoice): array
    {
        if (OneTimePurchase::tryFrom((string) ($invoice['metadata']['type'] ?? '')) !== null || ! isset($invoice['id'])) {
            return [];
        }

        // Tax is taken out (`total` minus `total_excluding_tax`), so the
        // referral program rewards on revenue, not on tax collected.
        $tax = max(0, (int) ($invoice['total'] ?? 0) - (int) ($invoice['total_excluding_tax'] ?? $invoice['total'] ?? 0));
        $line = $invoice['lines']['data'][0] ?? [];

        return [new SubscriptionPaymentSucceeded(
            gateway: PaymentGateway::Stripe,
            subscriptionId: $this->invoiceSubscriptionId($invoice),
            customerId: $this->id($invoice['customer'] ?? null),
            reference: (string) $invoice['id'],
            // Newer Stripe API versions moved the intent under `payments`.
            paymentReference: $this->id($invoice['payment_intent'] ?? $invoice['payments']['data'][0]['payment']['payment_intent'] ?? null),
            amountCents: max(0, (int) ($invoice['amount_paid'] ?? 0) - $tax),
            currency: (string) ($invoice['currency'] ?? config('payments.currency')),
            isRenewal: ($invoice['billing_reason'] ?? null) === 'subscription_cycle',
            priceReference: $line['price']['id'] ?? $line['pricing']['price_details']['price'] ?? null,
        )];
    }

    /**
     * The invoice's subscription, wherever this API version put it.
     *
     * @param  array<string, mixed>  $invoice
     */
    private function invoiceSubscriptionId(array $invoice): ?string
    {
        return $this->id(
            $invoice['subscription']
            ?? $invoice['parent']['subscription_details']['subscription']
            ?? $invoice['lines']['data'][0]['subscription']
            ?? null,
        );
    }

    /**
     * Stripe sends a related object either as its id or expanded.
     */
    private function id(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value['id'] ?? null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
