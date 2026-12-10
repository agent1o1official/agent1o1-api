<?php

namespace Agent1o1\Inference\Enums;

/**
 * Why a source can't be chosen or used right now.
 */
enum ModelSourceUnavailable: string
{
    /** The operator paused the provider behind it. */
    case Paused = 'paused';

    /** Prices are enforced and this source's price is not verified yet. */
    case PriceUnverified = 'price_unverified';

    /** The workspace's key policy doesn't allow the platform's keys here. */
    case PolicyNever = 'policy_never';

    /** No usable key of the member's covers it. */
    case NeedsKey = 'needs_key';

    /** Gone: the route was removed or switched off. */
    case Gone = 'gone';

    /**
     * What a member is told.
     */
    public function message(): string
    {
        return match ($this) {
            self::Paused => 'Temporarily unavailable.',
            self::PriceUnverified => 'Not available yet.',
            self::PolicyNever => 'Your workspace uses its own keys for this model.',
            self::NeedsKey => 'Add a key for this provider in Settings → AI Providers.',
            self::Gone => 'No longer offered.',
        };
    }
}
