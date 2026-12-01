<?php

namespace App\Services\Billing\Gateways;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use App\Exceptions\Billing\PaymentGatewayUnavailableException;
use App\Exceptions\Billing\PaymentsUnavailableException;
use App\Models\Billing\Subscription;
use App\Services\Billing\Gateways\Contracts\PaymentGatewayDriver;
use App\Services\Billing\Gateways\Razorpay\RazorpayGateway;
use App\Services\Billing\Gateways\Stripe\StripeGateway;
use Illuminate\Contracts\Container\Container;

/**
 * The one place that knows which payment gateways exist, which of them may
 * take a new payment, and which driver serves a given record.
 *
 * Two questions are kept apart on purpose:
 *
 * - `acceptsPayments()`: may a *new* purchase go through this gateway? The
 *   env switch (`STRIPE_ENABLED`, `RAZORPAY_ENABLED`) AND its keys.
 * - `driver()` / `forSubscription()`: serve an *existing* customer (cancel,
 *   invoices, webhooks). Only needs the keys, so switching a gateway off
 *   never strands the people already paying through it.
 */
class GatewayManager
{
    /**
     * @var array<string, class-string<PaymentGatewayDriver>>
     */
    private const array DRIVERS = [
        'stripe' => StripeGateway::class,
        'razorpay' => RazorpayGateway::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function driver(PaymentGateway $gateway): PaymentGatewayDriver
    {
        return $this->container->make(self::DRIVERS[$gateway->value]);
    }

    /**
     * The driver that manages `$subscription`, whether or not its gateway is
     * still taking new payments.
     *
     * @throws PaymentGatewayException when the gateway's keys are gone, so
     *                                 nothing can be done with it at all.
     */
    public function forSubscription(Subscription $subscription): PaymentGatewayDriver
    {
        $driver = $this->driver($subscription->gateway);

        if (! $driver->isConfigured()) {
            throw new PaymentGatewayException($subscription->gateway, 'The gateway is not configured on this server.');
        }

        return $driver;
    }

    /**
     * Whether the env switch for `$gateway` is on, keys aside.
     */
    public function isEnabled(PaymentGateway $gateway): bool
    {
        return (bool) config("payments.gateways.{$gateway->value}.enabled", false);
    }

    public function acceptsPayments(PaymentGateway $gateway): bool
    {
        return $this->isEnabled($gateway) && $this->driver($gateway)->isConfigured();
    }

    /**
     * Gateways a customer can pay through right now, in display order.
     *
     * @return list<PaymentGateway>
     */
    public function available(): array
    {
        return array_values(array_filter(
            PaymentGateway::cases(),
            fn (PaymentGateway $gateway): bool => $this->acceptsPayments($gateway),
        ));
    }

    /**
     * Gateways whose keys are present, whether or not they take new
     * payments: the ones the catalogue can be priced on.
     *
     * @return list<PaymentGateway>
     */
    public function configured(): array
    {
        return array_values(array_filter(
            PaymentGateway::cases(),
            fn (PaymentGateway $gateway): bool => $this->driver($gateway)->isConfigured(),
        ));
    }

    public function anyAvailable(): bool
    {
        return $this->available() !== [];
    }

    /**
     * The gateway pre-selected for a customer who hasn't chosen: the
     * configured default when it is available, else the first one that is.
     */
    public function default(): ?PaymentGateway
    {
        $available = $this->available();
        $configured = PaymentGateway::tryFrom((string) config('payments.default_gateway'));

        if ($configured !== null && in_array($configured, $available, true)) {
            return $configured;
        }

        return $available[0] ?? null;
    }

    /**
     * The gateway a new purchase goes through: the one asked for, or the
     * default when none was.
     *
     * @throws PaymentsUnavailableException when no gateway is available at all.
     * @throws PaymentGatewayUnavailableException when the one asked for is off.
     */
    public function resolveForPurchase(?PaymentGateway $requested = null): PaymentGateway
    {
        $default = $this->default();

        if ($default === null) {
            throw new PaymentsUnavailableException;
        }

        if ($requested === null) {
            return $default;
        }

        if (! $this->acceptsPayments($requested)) {
            throw new PaymentGatewayUnavailableException($requested);
        }

        return $requested;
    }

    /**
     * Refuses a charge on an existing subscription (a plan change) when its
     * gateway has been switched off for new payments.
     *
     * @throws PaymentGatewayUnavailableException|PaymentsUnavailableException
     */
    public function ensureAcceptsPayments(PaymentGateway $gateway): void
    {
        if ($this->acceptsPayments($gateway)) {
            return;
        }

        throw $this->anyAvailable()
            ? new PaymentGatewayUnavailableException($gateway)
            : new PaymentsUnavailableException;
    }

    /**
     * The `payments` block the billing API sends with plans and the
     * overview: enough for the client to render a gateway picker, or the
     * "purchases unavailable" state when the list is empty.
     *
     * @return array{enabled: bool, default_gateway: string|null, currency: string, gateways: list<array{id: string, label: string, payment_methods: string, checkout_flow: string}>}
     */
    public function summary(): array
    {
        return [
            'enabled' => $this->anyAvailable(),
            'default_gateway' => $this->default()?->value,
            'currency' => (string) config('payments.currency'),
            'gateways' => array_map(fn (PaymentGateway $gateway): array => [
                'id' => $gateway->value,
                'label' => $gateway->label(),
                'payment_methods' => $gateway->paymentMethodsLabel(),
                'checkout_flow' => $gateway->checkoutFlow(),
            ], $this->available()),
        ];
    }
}
