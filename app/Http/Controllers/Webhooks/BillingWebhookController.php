<?php

namespace App\Http\Controllers\Webhooks;

use Agent1o1\Toolbox\Http\Safety\LocalDevelopmentRequest;
use App\Enums\Billing\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Services\Billing\Webhooks\WebhookIngestor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives every payment gateway's webhooks. The gateway comes from the
 * route (`stripe/webhook`, `razorpay/webhook`); everything after the
 * signature check is shared through `WebhookIngestor`.
 *
 * Deliveries are accepted whether or not the gateway currently takes new
 * payments: switching a gateway off must never stop its existing customers'
 * renewals, cancellations and refunds from being recorded.
 */
class BillingWebhookController extends Controller
{
    public function __invoke(Request $request, WebhookIngestor $ingestor, LocalDevelopmentRequest $local): Response
    {
        $gateway = PaymentGateway::from((string) $request->route('gateway'));
        $handler = $ingestor->handler($gateway);

        // Without a signing secret anyone could forge an event that grants
        // credits or plans, so the endpoint refuses to serve at all rather
        // than fail open, except for tests and a developer's own machine.
        if (! $handler->isConfigured()) {
            abort_unless(
                app()->environment('testing') || $local->matches($request),
                503,
                "The {$gateway->label()} webhook signing secret is not configured.",
            );
        } elseif (! $handler->hasValidSignature($request)) {
            abort(403, 'Invalid webhook signature.');
        }

        $delivery = $handler->delivery($request);

        if ($delivery === null) {
            return new Response('Webhook ignored: no event id.', 200);
        }

        return $ingestor->ingest($delivery)
            ? new Response('Webhook Handled', 200)
            : new Response('Webhook already processed', 200);
    }
}
