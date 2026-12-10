<?php

namespace App\Listeners\Ai;

use Agent1o1\Inference\Events\UntrustedPriceCall;
use Laravel\Pulse\Facades\Pulse;

/**
 * Counts every platform call on an untrusted price to Pulse
 * (`ai_untrusted_price_call`), so the price book report can show exactly what
 * `enforce` would block before it is switched on.
 */
class CountUntrustedPriceCall
{
    public function handle(UntrustedPriceCall $event): void
    {
        Pulse::record('ai_untrusted_price_call', "{$event->provider}:{$event->model}")->count();
    }
}
