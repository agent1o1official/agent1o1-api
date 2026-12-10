<?php

namespace App\Contracts\Ai;

use App\Enums\Ai\PriceEnforcement;

/**
 * Where the operator's choice of price enforcement is kept: the app stores
 * it with its other billing settings. See `PriceEnforcement::current()`.
 */
interface PriceEnforcementSetting
{
    /**
     * The mode the operator chose, or null when none is set.
     */
    public function priceEnforcement(): ?PriceEnforcement;
}
