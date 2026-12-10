<?php

namespace Agent1o1\Inference;

use Agent1o1\Inference\Enums\PriceEnforcement;
use Agent1o1\Inference\Events\UntrustedPriceCall;
use Illuminate\Support\Facades\Event;

/**
 * Whether a call may run on the platform's own key given how far its model's
 * price can be trusted (`billing.price_enforcement`). A call on a
 * workspace's own key never comes here: the workspace pays the provider.
 *
 * Under `warn`, every platform call on an untrusted price is announced
 * (`UntrustedPriceCall`), so the price book report can show exactly what
 * `enforce` would block before it is switched on.
 */
class PriceGate
{
    public function __construct(private readonly ModelPrices $prices) {}

    /**
     * A null model is the provider's default model (embeddings), which has
     * no catalog price to check, so it is always allowed.
     */
    public function allowsPlatformCall(string $provider, ?string $model): bool
    {
        $mode = PriceEnforcement::current();

        if ($mode === PriceEnforcement::Off || $model === null) {
            return true;
        }

        if ($this->prices->status($provider, $model)?->isTrusted()) {
            return true;
        }

        Event::dispatch(new UntrustedPriceCall($provider, $model));

        return $mode !== PriceEnforcement::Enforce;
    }

    public function enforcing(): bool
    {
        return PriceEnforcement::current() === PriceEnforcement::Enforce;
    }
}
