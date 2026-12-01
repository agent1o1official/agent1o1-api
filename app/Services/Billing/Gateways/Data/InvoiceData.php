<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\PaymentGateway;
use Carbon\CarbonImmutable;

/**
 * An invoice as any gateway reports it, in the currency's minor unit.
 * Invoices stay the gateway's record and are read live, never mirrored.
 */
final readonly class InvoiceData
{
    public function __construct(
        public PaymentGateway $gateway,
        public string $id,
        public ?string $number,
        public string $status,
        public string $currency,
        public ?string $description,
        public int $total,
        public int $subtotal,
        public int $tax,
        public int $amountDue,
        public CarbonImmutable $date,
        public ?CarbonImmutable $dueDate,
        public ?string $hostedUrl,
        public ?string $pdfUrl,
        /**
         * Where this invoice sits in the gateway's list, for cursor
         * pagination: Stripe pages by invoice id, Razorpay by offset.
         */
        public ?string $cursor = null,
    ) {}
}
