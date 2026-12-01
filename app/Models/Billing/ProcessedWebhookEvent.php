<?php

namespace App\Models\Billing;

use App\Enums\Billing\PaymentGateway;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Dedupes inbound gateway webhook deliveries by event id: every gateway
 * retries delivery, so `BillingWebhookController` claims an event here before
 * processing it.
 *
 * @property PaymentGateway $gateway
 */
#[Fillable(['gateway', 'event_id', 'type', 'processed_at'])]
class ProcessedWebhookEvent extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'processed_at' => 'datetime',
        ];
    }
}
