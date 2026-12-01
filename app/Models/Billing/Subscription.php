<?php

namespace App\Models\Billing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Workspaces\Workspace;
use Database\Factories\Billing\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A recurring subscription at any payment gateway, mirrored locally from the
 * gateway's webhooks. The gateway owns the billing; this row owns what the
 * app does with it, through the entitlement checks below, which read only
 * the normalised `status` and dates and so behave the same for every gateway.
 *
 * @property PaymentGateway $gateway
 * @property SubscriptionStatus $status
 * @property BillingInterval|null $interval
 */
#[Fillable([
    'workspace_id',
    'plan_id',
    'type',
    'gateway',
    'gateway_id',
    'gateway_customer_id',
    'status',
    'gateway_price',
    'interval',
    'quantity',
    'trial_ends_at',
    'ends_at',
    'current_period_starts_at',
    'current_period_ends_at',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory, HasUuids;

    public const string DEFAULT_TYPE = 'default';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'status' => SubscriptionStatus::class,
            'interval' => BillingInterval::class,
            'quantity' => 'integer',
            'trial_ends_at' => 'datetime',
            'ends_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'dunning_started_at' => 'datetime',
            'dunning_attempts' => 'integer',
            'trial_ending_notified_at' => 'datetime',
            'ending_notified_at' => 'datetime',
        ];
    }

    /**
     * Whether this subscription entitles its workspace to its plan right
     * now: trialing or active, and not past a scheduled end. A canceled
     * subscription still entitles until its paid period runs out.
     */
    public function valid(): bool
    {
        return in_array($this->status, SubscriptionStatus::entitling(), true) && ! $this->ended();
    }

    /**
     * Paid-for and running: `valid()` minus any trial.
     */
    public function active(): bool
    {
        return $this->status === SubscriptionStatus::Active && ! $this->ended();
    }

    public function onTrial(): bool
    {
        return $this->status === SubscriptionStatus::Trialing
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    /**
     * Canceled, or scheduled to be: an end date is set.
     */
    public function canceled(): bool
    {
        return $this->ends_at !== null;
    }

    /**
     * Canceled but still inside the period that was paid for.
     */
    public function onGracePeriod(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isFuture();
    }

    /**
     * Canceled and the paid period is over.
     */
    public function ended(): bool
    {
        return $this->ends_at !== null && ! $this->ends_at->isFuture();
    }

    public function pastDue(): bool
    {
        return $this->status === SubscriptionStatus::PastDue;
    }

    /**
     * Still exists at the gateway and may bill again. A workspace may only
     * hold one of these at a time, whichever gateway it is on.
     */
    public function isLive(): bool
    {
        return in_array($this->status, SubscriptionStatus::live(), true) && ! $this->ended();
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeEntitling(Builder $query): Builder
    {
        return $query
            ->whereIn('status', SubscriptionStatus::entitlingValues())
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeForGateway(Builder $query, PaymentGateway $gateway, string $gatewayId): Builder
    {
        return $query->where('gateway', $gateway)->where('gateway_id', $gatewayId);
    }

    /**
     * Whether the gateway is failing to collect on this subscription.
     *
     * Deliberately not an entitlement check: this app grants no grace period,
     * so `Workspace::activeSubscription()` has already withdrawn the plan by
     * the time this returns true. It exists so the billing screen can say why.
     */
    public function inDunning(): bool
    {
        return $this->dunning_started_at !== null;
    }

    /**
     * Records a failed collection attempt. `dunning_started_at` is set once
     * and then left alone, so it marks the beginning of the failing cycle
     * rather than the latest retry.
     */
    public function markDunning(?string $invoiceId, int $attempts): void
    {
        $this->forceFill([
            'dunning_started_at' => $this->dunning_started_at ?? now(),
            'dunning_invoice_id' => $invoiceId,
            'dunning_attempts' => max($attempts, $this->dunning_attempts + 1),
        ])->save();
    }

    /**
     * Collection succeeded: the cycle is over. Returns whether there was
     * actually a cycle to clear, so callers only announce a recovery that the
     * customer was told about in the first place.
     */
    public function clearDunning(): bool
    {
        if (! $this->inDunning()) {
            return false;
        }

        $this->forceFill([
            'dunning_started_at' => null,
            'dunning_invoice_id' => null,
            'dunning_attempts' => 0,
        ])->save();

        return true;
    }

    /**
     * Records that the trial-ending reminder was sent, so
     * `billing:notify-trial-ending` never sends it twice for the same trial.
     */
    public function markTrialEndingNotified(): void
    {
        $this->forceFill(['trial_ending_notified_at' => now()])->save();
    }

    /**
     * Records that the subscription-ending reminder was sent, so
     * `billing:notify-subscription-ending` never sends it twice.
     */
    public function markEndingNotified(): void
    {
        $this->forceFill(['ending_notified_at' => now()])->save();
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Same relation as `workspace()`: kept for code that asks who owns the
     * subscription generically.
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->workspace();
    }
}
