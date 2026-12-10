<?php

namespace Agent1o1\Inference\Access;

/**
 * The order a call will try its sources in, before rate limits: each hop is
 * a provider/model pair on either a workspace key (`credentialId`) or the
 * platform's key. `unpricedHops` counts platform hops skipped because their
 * price isn't trusted under price enforcement.
 */
final readonly class RoutePlan
{
    /**
     * @param  list<array{provider: string, model: ?string, credential: ?CredentialRef}>  $hops
     */
    public function __construct(
        public array $hops,
        public int $unpricedHops,
        public bool $strict,
    ) {}
}
