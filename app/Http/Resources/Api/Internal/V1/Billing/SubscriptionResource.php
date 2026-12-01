<?php

namespace App\Http\Resources\Api\Internal\V1\Billing;

use App\Models\Billing\Subscription;
use App\Services\Billing\Gateways\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * `capabilities` says what the subscription's gateway supports, so the
     * billing screen only offers what will work: Razorpay has no billing
     * portal and cannot undo a scheduled cancellation, for example.
     * `accepts_changes` is false while its gateway is switched off for new
     * payments, which blocks plan changes but never cancelling.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $gateways = app(GatewayManager::class);

        return [
            'id' => $this->id,
            'type' => $this->type,
            'gateway' => $this->gateway->value,
            'status' => $this->status->value,
            'interval' => $this->interval?->value,
            'trial_ends_at' => $this->trial_ends_at,
            'ends_at' => $this->ends_at,
            'current_period_starts_at' => $this->current_period_starts_at,
            'current_period_ends_at' => $this->current_period_ends_at,
            'on_grace_period' => $this->onGracePeriod(),
            'accepts_changes' => $gateways->acceptsPayments($this->gateway),
            'capabilities' => $gateways->driver($this->gateway)->capabilities()->toArray(),
            'plan' => PlanResource::make($this->whenLoaded('plan')),
        ];
    }
}
