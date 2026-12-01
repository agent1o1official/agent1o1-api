<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\PaymentGateway;

/**
 * What the frontend needs to send the customer off to pay. Exactly one of
 * `$url` (redirect to a hosted checkout page) or `$modal` (open the
 * gateway's embedded checkout with these options) is set, matching
 * `PaymentGateway::checkoutFlow()`.
 */
final readonly class CheckoutSession
{
    /**
     * @param  array<string, mixed>|null  $modal
     */
    private function __construct(
        public PaymentGateway $gateway,
        public string $reference,
        public ?string $url,
        public ?array $modal,
    ) {}

    public static function redirect(PaymentGateway $gateway, string $reference, string $url): self
    {
        return new self($gateway, $reference, $url, null);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public static function modal(PaymentGateway $gateway, string $reference, array $options): self
    {
        return new self($gateway, $reference, null, $options);
    }

    /**
     * The `checkout` block of every checkout response: one shape for every
     * gateway, so the client branches on `flow` and nothing else.
     *
     * @return array{gateway: string, flow: string, reference: string, url: string|null, options: array<string, mixed>|null}
     */
    public function toArray(): array
    {
        return [
            'gateway' => $this->gateway->value,
            'flow' => $this->url !== null ? 'redirect' : 'modal',
            'reference' => $this->reference,
            'url' => $this->url,
            'options' => $this->modal,
        ];
    }
}
