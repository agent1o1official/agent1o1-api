<?php

namespace App\Services\Billing\Gateways\Razorpay;

/**
 * Razorpay's HMAC-SHA256 signatures, compared in constant time.
 *
 * - Checkout returns `razorpay_signature` over `order_id|payment_id` (an
 *   order) or `payment_id|subscription_id` (a subscription), keyed with the
 *   API key secret.
 * - Webhooks carry `X-Razorpay-Signature` over the raw body, keyed with the
 *   webhook secret.
 */
class RazorpaySignature
{
    public function validOrderPayment(string $orderId, string $paymentId, string $signature): bool
    {
        return $this->matches("{$orderId}|{$paymentId}", $signature, $this->keySecret());
    }

    public function validSubscriptionPayment(string $subscriptionId, string $paymentId, string $signature): bool
    {
        return $this->matches("{$paymentId}|{$subscriptionId}", $signature, $this->keySecret());
    }

    public function validWebhook(string $rawBody, string $signature): bool
    {
        return $this->matches($rawBody, $signature, (string) config('payments.gateways.razorpay.webhook_secret'));
    }

    private function matches(string $payload, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    private function keySecret(): string
    {
        return (string) config('payments.gateways.razorpay.key_secret');
    }
}
