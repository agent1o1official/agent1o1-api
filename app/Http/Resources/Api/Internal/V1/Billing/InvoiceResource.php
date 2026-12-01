<?php

namespace App\Http\Resources\Api\Internal\V1\Billing;

use App\Services\Billing\Gateways\Data\InvoiceData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Number;

/**
 * @property-read InvoiceData $resource
 */
class InvoiceResource extends JsonResource
{
    /**
     * Money is returned twice over: `*_raw` in the currency's minor unit for
     * arithmetic and sorting, and the `*` fields pre-formatted for display.
     * A client that formats its own money should read the raw pair and
     * ignore the rest, rather than parsing the formatted string back.
     *
     * `hosted_invoice_url` and `invoice_pdf` are the gateway's own documents:
     * rendering them locally would duplicate what the gateway already
     * generates, brands, and keeps correct. Razorpay offers no PDF link, so
     * `invoice_pdf` is null there and the hosted page carries the download.
     *
     * `description` is what the invoice was for, so a list can say more than
     * its number: the invoice's own memo when one was set, else its first
     * line item (the plan, the credit pack, the overage).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $invoice = $this->resource;

        return [
            'id' => $invoice->id,
            'gateway' => $invoice->gateway->value,
            'number' => $invoice->number,
            'status' => $invoice->status,
            'currency' => $invoice->currency,
            'description' => $invoice->description,
            'total' => $this->money($invoice->total, $invoice->currency),
            'total_raw' => $invoice->total,
            'subtotal' => $this->money($invoice->subtotal, $invoice->currency),
            'tax' => $this->money($invoice->tax, $invoice->currency),
            'amount_due' => $this->money($invoice->amountDue, $invoice->currency),
            'amount_due_raw' => $invoice->amountDue,
            'date' => $invoice->date->toIso8601String(),
            'due_date' => $invoice->dueDate?->toIso8601String(),
            'hosted_invoice_url' => $invoice->hostedUrl,
            'invoice_pdf' => $invoice->pdfUrl,
        ];
    }

    private function money(int $minorUnits, string $currency): string
    {
        return (string) Number::currency(
            $minorUnits / 100,
            in: strtoupper($currency),
            locale: str_replace('_', '-', (string) config('payments.currency_locale', 'en_US')),
        );
    }
}
