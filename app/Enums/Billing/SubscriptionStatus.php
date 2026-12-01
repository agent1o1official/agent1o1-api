<?php

namespace App\Enums\Billing;

/**
 * A subscription's state, normalised across gateways. Each gateway driver
 * maps its own vocabulary onto these (Stripe's `trialing`, Razorpay's
 * `authenticated`, ...), so entitlement rules are written once, here and on
 * `Subscription`, rather than once per processor.
 */
enum SubscriptionStatus: string
{
    /** Created at the gateway, first payment not yet authorised. */
    case Incomplete = 'incomplete';

    /** The first payment was never completed and the gateway gave up. */
    case IncompleteExpired = 'incomplete_expired';

    case Trialing = 'trialing';
    case Active = 'active';

    /** A renewal charge failed and the gateway is retrying. */
    case PastDue = 'past_due';

    /** Retries exhausted without the subscription being canceled. */
    case Unpaid = 'unpaid';

    case Paused = 'paused';
    case Canceled = 'canceled';

    /**
     * Statuses that can ever entitle a workspace to its plan. `PastDue` is
     * deliberately absent: this app grants no grace period on a failed
     * charge, because every run costs real model spend.
     *
     * @return list<self>
     */
    public static function entitling(): array
    {
        return [self::Trialing, self::Active];
    }

    /**
     * @return list<string>
     */
    public static function entitlingValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::entitling());
    }

    /**
     * Statuses of a subscription that still exists at the gateway and may
     * yet bill again: anything not finished for good. Used to stop a
     * workspace from opening a second subscription on another gateway.
     *
     * @return list<self>
     */
    public static function live(): array
    {
        return [self::Incomplete, self::Trialing, self::Active, self::PastDue, self::Unpaid, self::Paused];
    }

    /**
     * @return list<string>
     */
    public static function liveValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::live());
    }

    public function label(): string
    {
        return match ($this) {
            self::Incomplete => 'Incomplete',
            self::IncompleteExpired => 'Expired',
            self::Trialing => 'Trialing',
            self::Active => 'Active',
            self::PastDue => 'Past due',
            self::Unpaid => 'Unpaid',
            self::Paused => 'Paused',
            self::Canceled => 'Canceled',
        };
    }
}
