<?php

namespace App\Services\Billing\Gateways\Stripe;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use App\Models\Billing\BillingCustomer;
use App\Models\Workspaces\Workspace;
use Illuminate\Support\Facades\Cache;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * The workspace's Stripe customer: created on its first checkout and
 * remembered in `billing_customers`, so every later call (invoices, portal,
 * overage) is billed to the same Stripe customer.
 */
class StripeCustomers
{
    public function __construct(private readonly StripeClient $stripe) {}

    public function idFor(Workspace $workspace): ?string
    {
        return $workspace->billingCustomerId(PaymentGateway::Stripe);
    }

    /**
     * The workspace's Stripe customer id, creating the customer on first
     * use. Serialised per workspace and created with an idempotency key, so
     * two concurrent checkouts never leave the workspace with two customers.
     */
    public function createOrGet(Workspace $workspace): string
    {
        $existing = $this->idFor($workspace);

        if ($existing !== null) {
            return $existing;
        }

        return Cache::lock("billing:stripe-customer:{$workspace->id}", 30)->block(15, function () use ($workspace): string {
            $existing = $this->idFor($workspace);

            if ($existing !== null) {
                return $existing;
            }

            $owner = $workspace->owner;

            try {
                $customer = $this->stripe->customers->create(array_filter([
                    'name' => $workspace->name,
                    'email' => $owner?->email,
                    'metadata' => ['workspace_id' => (string) $workspace->id],
                ]), ['idempotency_key' => "workspace-customer:{$workspace->id}"]);
            } catch (ApiErrorException $exception) {
                throw new PaymentGatewayException(PaymentGateway::Stripe, $exception->getMessage(), $exception->getHttpStatus(), $exception);
            }

            $this->remember($workspace, $customer->id);

            return $customer->id;
        });
    }

    /**
     * Records a customer id Stripe reported for the workspace (from a
     * webhook), unless it already has one.
     */
    public function remember(Workspace $workspace, string $customerId): void
    {
        BillingCustomer::query()->firstOrCreate(
            ['workspace_id' => $workspace->id, 'gateway' => PaymentGateway::Stripe],
            ['gateway_customer_id' => $customerId],
        );
    }

    public function findWorkspace(string $customerId): ?Workspace
    {
        return BillingCustomer::findWorkspace(PaymentGateway::Stripe, $customerId);
    }
}
