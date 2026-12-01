<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\WebhookFailure;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookFailure>
 */
class WebhookFailureFactory extends Factory
{
    protected $model = WebhookFailure::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gateway' => PaymentGateway::Stripe,
            'event_id' => 'evt_'.Str::random(24),
            'type' => 'checkout.session.completed',
            'error' => 'database unavailable',
            'attempts' => 1,
            'first_failed_at' => now()->subHour(),
            'last_failed_at' => now()->subHour(),
        ];
    }

    public function razorpay(): static
    {
        return $this->state(fn (): array => [
            'gateway' => PaymentGateway::Razorpay,
            'event_id' => 'evt_'.Str::random(14),
            'type' => 'order.paid',
            'payload' => ['event' => 'order.paid', 'payload' => []],
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => ['resolved_at' => now()]);
    }
}
