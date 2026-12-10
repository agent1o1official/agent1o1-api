<?php

namespace App\Events\Ai;

/**
 * A call ran on the platform's own key with a model whose price is not
 * trusted, because `PriceGate` is warning rather than enforcing.
 */
class UntrustedPriceCall
{
    public function __construct(
        public readonly string $provider,
        public readonly string $model,
    ) {}
}
