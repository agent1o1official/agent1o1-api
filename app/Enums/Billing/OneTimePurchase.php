<?php

namespace App\Enums\Billing;

/**
 * The things bought with a single payment rather than a subscription. The
 * value travels in the gateway's payment metadata, so the webhook knows
 * which local row the money pays for.
 */
enum OneTimePurchase: string
{
    case CreditPack = 'credit_pack';
    case PlanGrant = 'plan_grant';

    /**
     * The metadata key holding the purchased row's id. Kept alongside the
     * generic `purchase_id` so payments made before it existed still resolve.
     */
    public function idKey(): string
    {
        return match ($this) {
            self::CreditPack => 'credit_pack_id',
            self::PlanGrant => 'plan_grant_id',
        };
    }
}
