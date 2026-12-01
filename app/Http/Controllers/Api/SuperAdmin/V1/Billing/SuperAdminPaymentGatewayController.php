<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Billing\Subscription;
use App\Models\Billing\WebhookFailure;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Billing\Webhooks\Handlers\RazorpayWebhookHandler;
use App\Services\Billing\Webhooks\Handlers\StripeWebhookHandler;
use App\Services\Billing\Webhooks\WebhookIngestor;

class SuperAdminPaymentGatewayController extends Controller
{
    /**
     * Every payment gateway's state as the server sees it: switched on in
     * the env, keys present, taking payments, webhook secret set, where its
     * webhook must point, which events it must send, and how much depends
     * on it. Configuration is env-only, so this is read-only.
     */
    public function index(GatewayManager $gateways, WebhookIngestor $webhooks)
    {
        $liveByGateway = Subscription::query()
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->selectRaw('gateway, count(*) as aggregate')
            ->groupBy('gateway')
            ->pluck('aggregate', 'gateway');

        $failuresByGateway = WebhookFailure::query()
            ->unresolved()
            ->selectRaw('gateway, count(*) as aggregate')
            ->groupBy('gateway')
            ->pluck('aggregate', 'gateway');

        $rows = array_map(fn (PaymentGateway $gateway): array => [
            'id' => $gateway->value,
            'label' => $gateway->label(),
            'payment_methods' => $gateway->paymentMethodsLabel(),
            'enabled' => $gateways->isEnabled($gateway),
            'configured' => $gateways->driver($gateway)->isConfigured(),
            'accepting_payments' => $gateways->acceptsPayments($gateway),
            'is_default' => $gateways->default() === $gateway,
            'webhook_configured' => $webhooks->handler($gateway)->isConfigured(),
            'webhook_url' => route("billing.webhooks.{$gateway->value}"),
            'webhook_events' => $gateway === PaymentGateway::Stripe ? StripeWebhookHandler::EVENTS : RazorpayWebhookHandler::EVENTS,
            'capabilities' => $gateways->driver($gateway)->capabilities()->toArray(),
            'live_subscriptions' => (int) ($liveByGateway[$gateway->value] ?? 0),
            'unresolved_webhook_failures' => (int) ($failuresByGateway[$gateway->value] ?? 0),
        ], PaymentGateway::cases());

        return ApiResponse::success([
            'payments_enabled' => $gateways->anyAvailable(),
            'currency' => (string) config('payments.currency'),
            'gateways' => $rows,
        ]);
    }
}
