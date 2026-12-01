<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'plan_id' => Plan::factory(),
            'type' => Subscription::DEFAULT_TYPE,
            'gateway' => PaymentGateway::Stripe,
            'gateway_id' => 'sub_'.Str::random(24),
            'status' => SubscriptionStatus::Active,
            'gateway_price' => 'price_'.Str::random(14),
            'interval' => BillingInterval::Monthly,
            'quantity' => 1,
        ];
    }

    public function razorpay(): static
    {
        return $this->state(fn (): array => [
            'gateway' => PaymentGateway::Razorpay,
            'gateway_id' => 'sub_'.Str::random(14),
            'gateway_price' => 'plan_'.Str::random(14),
        ]);
    }

    public function status(SubscriptionStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }

    public function trialing(int $days = 14): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays($days),
        ]);
    }

    public function canceledAtPeriodEnd(): static
    {
        return $this->state(fn (): array => ['ends_at' => now()->addDays(10)]);
    }
}
