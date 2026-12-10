<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Enums\ModelSourceKind;
use Closure;

/**
 * Decides the order a model call tries its sources in. Pure: no queries, no
 * cache, no clock. Everything it needs is passed in, so it runs in
 * microseconds on the path of every call and is tested exhaustively.
 *
 * Automatic keeps the operator's route order; for each route the workspace's
 * key for that provider goes just ahead of the platform's (when the policy
 * still allows the platform's keys, and the platform's price is trusted
 * under price enforcement). A chosen platform route moves to the front; a
 * chosen own key moves its provider's route to the front. A strict choice
 * keeps only that source.
 */
final class RoutePlanner
{
    /**
     * @param  array<string, string|null>  $chain  provider => model, in the operator's order
     * @param  array<string, CredentialRef>  $credentials  the usable workspace key per provider
     * @param  Closure(string): bool  $configured  whether the platform can call a provider
     * @param  Closure(string, ?string): bool  $priced  whether the platform may bill a provider/model
     */
    public function plan(
        array $chain,
        array $credentials,
        bool $platformAllowed,
        Closure $configured,
        Closure $priced,
        ?SourcePreference $preference = null,
        ?RouteData $preferredRoute = null,
    ): RoutePlan {
        [$chain, $only, $platformOnly, $ownKeyOnly] = $this->apply($chain, $preference, $preferredRoute);

        $hops = [];
        $unpriced = 0;

        foreach ($chain as $provider => $model) {
            if ($only !== null && $provider !== $only) {
                continue;
            }

            if (isset($credentials[$provider]) && ! $platformOnly) {
                $hops[] = ['provider' => $provider, 'model' => $model, 'credential' => $credentials[$provider]];
            }

            if ($ownKeyOnly || ! $platformAllowed || ! $configured($provider)) {
                continue;
            }

            if (! $priced($provider, $model)) {
                $unpriced++;

                continue;
            }

            $hops[] = ['provider' => $provider, 'model' => $model, 'credential' => null];
        }

        return new RoutePlan($hops, $unpriced, $only !== null);
    }

    /**
     * The chain reordered for the choice, and what a strict choice keeps:
     * [chain, only this provider, platform key only, own key only].
     *
     * @param  array<string, string|null>  $chain
     * @return array{0: array<string, string|null>, 1: ?string, 2: bool, 3: bool}
     */
    private function apply(array $chain, ?SourcePreference $preference, ?RouteData $preferredRoute): array
    {
        $provider = match ($preference?->kind) {
            ModelSourceKind::Platform => $preferredRoute !== null && ($chain[$preferredRoute->provider] ?? null) === $preferredRoute->modelId ? $preferredRoute->provider : null,
            ModelSourceKind::OwnKey => array_key_exists((string) $preference->provider, $chain) ? $preference->provider : null,
            default => null,
        };

        // The chosen source isn't in this chain (its route is gone): Automatic.
        if ($provider === null) {
            return [$chain, null, false, false];
        }

        $chain = [$provider => $chain[$provider]] + $chain;

        if (! $preference->strict) {
            return [$chain, null, false, false];
        }

        return [$chain, $provider, $preference->kind === ModelSourceKind::Platform, $preference->kind === ModelSourceKind::OwnKey];
    }
}
