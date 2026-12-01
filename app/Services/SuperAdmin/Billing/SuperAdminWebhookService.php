<?php

namespace App\Services\SuperAdmin\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\WebhookFailure;
use App\Models\SuperAdmin\SuperAdmin;
use App\Services\Billing\Webhooks\WebhookDelivery;
use App\Services\Billing\Webhooks\WebhookIngestor;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Throwable;

class SuperAdminWebhookService
{
    public function __construct(
        private readonly StripeEvents $events,
        private readonly WebhookIngestor $ingestor,
        private readonly SuperAdminAuditLogger $audit,
    ) {}

    /**
     * Runs a gateway event through the billing webhook pipeline again, for
     * one the gateway gave up retrying. Called directly rather than through
     * the route, so no signature applies: a Stripe event is fetched back from
     * Stripe's API with our key, and a Razorpay one (Razorpay cannot hand an
     * event back) comes from the payload stored when it first failed.
     *
     * @return array{gateway: string, event_id: string, type: string}
     */
    public function replay(SuperAdmin $actor, PaymentGateway $gateway, string $eventId, string $reason): array
    {
        abort_if(
            $this->ingestor->alreadyProcessed($gateway, $eventId),
            409,
            'This event was already processed, so replaying it would do nothing.',
        );

        $failure = WebhookFailure::query()->where('gateway', $gateway)->where('event_id', $eventId)->first();
        $payload = $this->payload($gateway, $eventId, $failure);
        $type = (string) ($payload['type'] ?? $payload['event'] ?? $failure?->type ?? 'unknown');

        try {
            $this->ingestor->ingest(new WebhookDelivery($gateway, $eventId, $type, $payload));
        } catch (Throwable $e) {
            report($e);

            abort(502, 'The handler failed again: '.str($e->getMessage())->limit(200, ''));
        }

        $this->audit->record(
            $actor,
            'billing.webhook_replayed',
            $failure,
            null,
            ['gateway' => $gateway->value, 'event_id' => $eventId, 'type' => $type],
            $reason,
        );

        return ['gateway' => $gateway->value, 'event_id' => $eventId, 'type' => $type];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(PaymentGateway $gateway, string $eventId, ?WebhookFailure $failure): array
    {
        if ($gateway === PaymentGateway::Razorpay) {
            abort_if($failure?->payload === null, 404, 'No stored payload for this Razorpay event, and Razorpay cannot send it again.');

            return $failure->payload;
        }

        try {
            return $this->events->retrieve($eventId);
        } catch (InvalidRequestException) {
            // Stripe keeps events for 30 days; past that, the stored copy is
            // all there is.
            abort_if($failure?->payload === null, 404, 'Stripe has no such event (it keeps events for 30 days).');

            return $failure->payload;
        } catch (ApiErrorException) {
            abort(502, 'Stripe could not be reached. Try again in a moment.');
        }
    }
}
