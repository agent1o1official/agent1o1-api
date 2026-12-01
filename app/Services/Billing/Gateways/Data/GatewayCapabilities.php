<?php

namespace App\Services\Billing\Gateways\Data;

/**
 * What a gateway can do beyond taking a payment. Sent to the frontend with
 * the subscription so it only offers actions that will work, instead of
 * showing a button that answers `unsupported_by_gateway`.
 */
final readonly class GatewayCapabilities
{
    public function __construct(
        /** A hosted page where the customer manages cards and invoices. */
        public bool $billingPortal,
        /** Undoing a cancellation scheduled for the end of the period. */
        public bool $resume,
        /** An exact prorated invoice for a plan change before it is made. */
        public bool $swapPreview,
        /** Retention discounts applied to a live subscription. */
        public bool $retentionDiscount,
        /** Promotion codes typed in at checkout. */
        public bool $promotionCodes,
    ) {}

    /**
     * @return array{billing_portal: bool, resume: bool, swap_preview: bool, retention_discount: bool, promotion_codes: bool}
     */
    public function toArray(): array
    {
        return [
            'billing_portal' => $this->billingPortal,
            'resume' => $this->resume,
            'swap_preview' => $this->swapPreview,
            'retention_discount' => $this->retentionDiscount,
            'promotion_codes' => $this->promotionCodes,
        ];
    }
}
