<?php

namespace App\Services\SuperAdmin\System\Checks;

use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\WebhookFailure;
use App\Services\Billing\Gateways\GatewayManager;

/**
 * One payment gateway's health: keys present, whether it is taking new
 * payments, and no webhook events our handler is failing on. It does not
 * call the gateway: a live API call on every snapshot would cost rate limit.
 */
abstract class PaymentGatewayCheck implements HealthCheck
{
    abstract protected function gateway(): PaymentGateway;

    public function name(): string
    {
        return $this->gateway()->value;
    }

    public function run(): array
    {
        $gateway = $this->gateway();
        $gateways = app(GatewayManager::class);
        $label = $gateway->label();

        if (! $gateways->driver($gateway)->isConfigured()) {
            return ['status' => self::SKIPPED, 'message' => "{$label} is not configured."];
        }

        $accepting = $gateways->acceptsPayments($gateway);
        $open = WebhookFailure::query()->unresolved()->where('gateway', $gateway)->count();
        $details = ['accepting_payments' => $accepting, 'unresolved_webhook_failures' => $open];

        if ($open > 0) {
            return ['status' => self::DEGRADED, 'message' => "{$open} {$label} webhook event(s) failed and are unresolved.", 'details' => $details];
        }

        $state = $accepting ? 'is taking payments' : 'is configured but switched off for new payments';

        return ['status' => self::HEALTHY, 'message' => "{$label} {$state} and no webhook events are failing.", 'details' => $details];
    }
}
