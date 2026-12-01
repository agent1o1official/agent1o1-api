<?php

namespace App\Services\SuperAdmin\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Razorpay\RazorpayClient;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The one place the Super Admin API talks to a gateway to give money back,
 * kept apart so tests can swap it for a fake that never reaches a gateway.
 * The gateway is read off the payment id itself: a Stripe payment intent
 * (`pi_`) or a Razorpay payment (`pay_`).
 */
class SuperAdminRefunds
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly RazorpayClient $razorpay,
    ) {}

    public static function gatewayFor(string $paymentReference): PaymentGateway
    {
        return str_starts_with($paymentReference, 'pay_') ? PaymentGateway::Razorpay : PaymentGateway::Stripe;
    }

    /**
     * Refunds a payment of the workspace's own, in full or for
     * `$amountCents`, and returns the gateway's refund id. A payment that
     * belongs to someone else is refused.
     */
    public function refund(Workspace $workspace, string $paymentReference, ?int $amountCents): string
    {
        return match (self::gatewayFor($paymentReference)) {
            PaymentGateway::Stripe => $this->refundStripe($workspace, $paymentReference, $amountCents),
            PaymentGateway::Razorpay => $this->refundRazorpay($workspace, $paymentReference, $amountCents),
        };
    }

    private function refundStripe(Workspace $workspace, string $paymentIntentId, ?int $amountCents): string
    {
        $customerId = $workspace->billingCustomerId(PaymentGateway::Stripe);

        if ($customerId === null) {
            throw new HttpException(409, 'This workspace has no Stripe customer, so there is nothing to refund.');
        }

        try {
            $intent = $this->stripe->paymentIntents->retrieve($paymentIntentId);

            $owner = is_string($intent->customer) ? $intent->customer : $intent->customer?->id;

            if ($owner !== $customerId) {
                throw new HttpException(422, 'That payment does not belong to this workspace.');
            }

            return $this->stripe->refunds->create(array_filter([
                'payment_intent' => $paymentIntentId,
                'amount' => $amountCents,
            ]))->id;
        } catch (InvalidRequestException) {
            throw new HttpException(404, 'Stripe has no such payment.');
        } catch (ApiErrorException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Stripe, $exception->getMessage(), $exception->getHttpStatus(), $exception);
        }
    }

    /**
     * Razorpay payments carry no customer for one-off orders, so ownership
     * is proven through our own records: a purchase or subscription of this
     * workspace that the payment settled.
     */
    private function refundRazorpay(Workspace $workspace, string $paymentId, ?int $amountCents): string
    {
        $payment = $this->razorpay->find("payments/{$paymentId}");

        if ($payment === null) {
            throw new HttpException(404, 'Razorpay has no such payment.');
        }

        if (! $this->razorpayPaymentBelongsTo($workspace, $paymentId, $payment)) {
            throw new HttpException(422, 'That payment does not belong to this workspace.');
        }

        $refund = $this->razorpay->post("payments/{$paymentId}/refund", array_filter(['amount' => $amountCents]));

        return (string) $refund['id'];
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function razorpayPaymentBelongsTo(Workspace $workspace, string $paymentId, array $payment): bool
    {
        if ($workspace->creditPacks()->where('payment_reference', $paymentId)->exists()
            || $workspace->planGrants()->where('payment_reference', $paymentId)->exists()) {
            return true;
        }

        $customerId = $workspace->billingCustomerId(PaymentGateway::Razorpay);

        return $customerId !== null && ($payment['customer_id'] ?? null) === $customerId;
    }
}
