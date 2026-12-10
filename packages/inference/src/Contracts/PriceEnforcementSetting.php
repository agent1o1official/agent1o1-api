<?php

namespace Agent1o1\Inference\Contracts;

use Agent1o1\Inference\Enums\PriceEnforcement;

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
