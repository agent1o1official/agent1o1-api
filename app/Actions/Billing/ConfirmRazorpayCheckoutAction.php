<?php

namespace App\Actions\Billing;

use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\CreditPack;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Razorpay\RazorpayClient;
use App\Services\Billing\Gateways\Razorpay\RazorpaySignature;
use App\Services\Billing\Gateways\Razorpay\RazorpaySubscriptionMapper;
use App\Services\Billing\Webhooks\BillingEventProcessor;
use App\Services\Billing\Webhooks\Events\OneTimePaymentSucceeded;
use App\Services\Billing\Webhooks\Events\SubscriptionChanged;

/**
 * Settles a Razorpay checkout the moment the modal reports success, so the
 * customer sees their plan or credits straight away instead of waiting for
 * the webhook.
 *
 * Nothing from the browser is trusted beyond the ids: the signature proves
 * Razorpay issued them for our key, and the subscription or order is then
 * re-read from Razorpay's API before anything is granted. The result goes
 * through the same `BillingEventProcessor` as the webhook, whose handling is
 * idempotent, so the webhook arriving afterwards changes nothing.
 */
class ConfirmRazorpayCheckoutAction
{
    public function __construct(
        private readonly RazorpayClient $client,
        private readonly RazorpaySignature $signature,
        private readonly RazorpaySubscriptionMapper $mapper,
        private readonly BillingEventProcessor $processor,
    ) {}

    public function confirmSubscription(Workspace $workspace, string $subscriptionId, string $paymentId, string $signature): Subscription
    {
        abort_unless(
            $this->signature->validSubscriptionPayment($subscriptionId, $paymentId, $signature),
            422,
            'The payment signature is invalid.',
        );

        $subscription = $workspace->subscriptions()
            ->forGateway(PaymentGateway::Razorpay, $subscriptionId)
            ->first();

        abort_if($subscription === null, 404, 'Subscription not found.');

        $entity = $this->client->get("subscriptions/{$subscriptionId}");

        $this->processor->process(new SubscriptionChanged(
            PaymentGateway::Razorpay,
            $this->mapper->attributes($entity),
            (string) $workspace->id,
        ));

        return $subscription->refresh();
    }

    public function confirmOrder(Workspace $workspace, string $orderId, string $paymentId, string $signature): CreditPack|PlanGrant
    {
        abort_unless(
            $this->signature->validOrderPayment($orderId, $paymentId, $signature),
            422,
            'The payment signature is invalid.',
        );

        $purchase = $workspace->creditPacks()->where('checkout_reference', $orderId)->first()
            ?? $workspace->planGrants()->where('checkout_reference', $orderId)->first();

        abort_if($purchase === null, 404, 'Purchase not found.');

        $order = $this->client->get("orders/{$orderId}");

        // `paid` once Razorpay has captured the payment; until then the
        // webhook will complete the purchase when it is.
        if (($order['status'] ?? null) === 'paid') {
            $this->processor->process(new OneTimePaymentSucceeded(
                gateway: PaymentGateway::Razorpay,
                purchase: $purchase instanceof CreditPack ? OneTimePurchase::CreditPack : OneTimePurchase::PlanGrant,
                purchaseId: (string) $purchase->id,
                paymentReference: $paymentId,
                checkoutReference: $orderId,
                amountCents: (int) ($order['amount_paid'] ?? 0),
                currency: strtolower((string) ($order['currency'] ?? config('payments.currency'))),
            ));
        }

        return $purchase->refresh();
    }
}
