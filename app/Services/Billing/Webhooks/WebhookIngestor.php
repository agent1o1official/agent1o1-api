<?php

namespace App\Services\Billing\Webhooks;

use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\ProcessedWebhookEvent;
use App\Models\Billing\WebhookFailure;
use App\Services\Billing\Webhooks\Contracts\WebhookHandler;
use App\Services\Billing\Webhooks\Handlers\RazorpayWebhookHandler;
use App\Services\Billing\Webhooks\Handlers\StripeWebhookHandler;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Processes one verified webhook delivery exactly once: claims its event id,
 * hands every billing event it implies to `BillingEventProcessor`, and keeps
 * a `WebhookFailure` trace when that fails so the event can be replayed.
 *
 * Signature checks happen before this, in `BillingWebhookController`; a
 * super admin replay calls `ingest()` directly with a payload fetched from
 * (or stored for) the gateway.
 */
class WebhookIngestor
{
    /**
     * @var array<string, class-string<WebhookHandler>>
     */
    private const array HANDLERS = [
        'stripe' => StripeWebhookHandler::class,
        'razorpay' => RazorpayWebhookHandler::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly BillingEventProcessor $processor,
    ) {}

    public function handler(PaymentGateway $gateway): WebhookHandler
    {
        return $this->container->make(self::HANDLERS[$gateway->value]);
    }

    /**
     * @return bool false when the event had already been processed
     *
     * @throws Throwable when processing failed; the claim is released so the
     *                   gateway's own retry can succeed later.
     */
    public function ingest(WebhookDelivery $delivery): bool
    {
        if (! $this->claim($delivery)) {
            return false;
        }

        try {
            foreach ($this->handler($delivery->gateway)->events($delivery->payload) as $event) {
                $this->processor->process($event);
            }
        } catch (Throwable $exception) {
            // Claimed before handling so a concurrent redelivery is skipped,
            // but a claim whose handling failed must not outlive the failure:
            // the gateway's retry would otherwise be answered "already
            // processed" and the event (a paid credit pack, say) lost for good.
            $this->release($delivery);
            $this->recordFailure($delivery, $exception->getMessage());

            throw $exception;
        }

        $this->resolveFailure($delivery);

        return true;
    }

    public function alreadyProcessed(PaymentGateway $gateway, string $eventId): bool
    {
        return ProcessedWebhookEvent::query()
            ->where('gateway', $gateway)
            ->where('event_id', $eventId)
            ->exists();
    }

    private function claim(WebhookDelivery $delivery): bool
    {
        return DB::transaction(function () use ($delivery): bool {
            $exists = ProcessedWebhookEvent::query()
                ->where('gateway', $delivery->gateway)
                ->where('event_id', $delivery->eventId)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return false;
            }

            ProcessedWebhookEvent::query()->create([
                'gateway' => $delivery->gateway,
                'event_id' => $delivery->eventId,
                'type' => $delivery->type,
                'processed_at' => now(),
            ]);

            return true;
        });
    }

    private function release(WebhookDelivery $delivery): void
    {
        ProcessedWebhookEvent::query()
            ->where('gateway', $delivery->gateway)
            ->where('event_id', $delivery->eventId)
            ->delete();
    }

    /**
     * Bookkeeping must never change the outcome of the delivery itself.
     */
    private function recordFailure(WebhookDelivery $delivery, string $error): void
    {
        try {
            WebhookFailure::record($delivery->gateway, $delivery->eventId, $delivery->type, $error, $delivery->payload);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function resolveFailure(WebhookDelivery $delivery): void
    {
        try {
            WebhookFailure::resolve($delivery->gateway, $delivery->eventId);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
