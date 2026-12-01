<?php

namespace App\Http\Resources\Api\Internal\V1\Billing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\Plan;
use App\Services\Billing\Gateways\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Plan
 */
class PlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $available = app(GatewayManager::class)->available();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_monthly' => $this->price_monthly,
            'price_quarterly' => $this->price_quarterly,
            'price_yearly' => $this->price_yearly,
            'price_lifetime' => $this->price_lifetime,
            'credits_monthly' => $this->credits_monthly,
            'limits' => $this->limits,
            'features' => $this->features,
            'trial_days' => $this->trial_days,
            'badge' => $this->badge,
            'is_active' => $this->is_active,
            // What the pricing table shows, even while purchases are off.
            'offered_intervals' => $this->intervalValues($this->offeredIntervals()),
            // The intervals actually on sale through a gateway that takes
            // payments right now: a plan can have a price for one and still
            // have it withdrawn. Render the buy options from this, not from
            // whichever `price_*` fields are non-zero, or the screen will
            // offer a checkout that 422s on submit.
            'available_intervals' => $this->intervalValues(array_values(array_filter(
                BillingInterval::cases(),
                fn (BillingInterval $interval): bool => collect($available)
                    ->contains(fn (PaymentGateway $gateway): bool => $this->isSoldOn($interval, $gateway)),
            ))),
            // The same per gateway, for the gateway picker: a plan can be
            // priced on one gateway and not (yet) the other.
            'gateway_intervals' => collect($available)
                ->mapWithKeys(fn (PaymentGateway $gateway): array => [
                    $gateway->value => $this->intervalValues($this->availableIntervals($gateway)),
                ])
                ->all(),
        ];
    }

    /**
     * @param  list<BillingInterval>  $intervals
     * @return list<string>
     */
    private function intervalValues(array $intervals): array
    {
        return array_map(fn (BillingInterval $interval): string => $interval->value, $intervals);
    }
}
