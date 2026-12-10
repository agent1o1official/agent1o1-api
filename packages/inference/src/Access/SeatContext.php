<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Enums\PlatformKeyUsage;

/**
 * Everything about one member's seat in a workspace that decides where their
 * model calls run: the key policy, the working keys they could use (team
 * keys and their own personal keys, in preference order) and the sources the
 * workspace chose per model. Cached as one value (see `SeatContextRepository`).
 */
final readonly class SeatContext
{
    /**
     * @param  list<CredentialRef>  $credentials  in preference order: personal first, then a provider's default, then oldest
     * @param  array<string, array{route_id: ?string, own_key_provider: ?string, strict: bool}>  $preferences  catalog id => choice
     */
    public function __construct(
        public string $workspaceId,
        public ?string $userId,
        public PlatformKeyUsage $platformUsage,
        public bool $allowPersonalKeys,
        public bool $teamKeysCoverPersonalAssistants,
        public array $credentials,
        public array $preferences,
    ) {}

    public function preferenceFor(string $catalogId): ?SourcePreference
    {
        return SourcePreference::fromArray($this->preferences[$catalogId] ?? null);
    }

    /**
     * The keys that may be used for these providers, in preference order:
     * personal keys only where the workspace allows them (and only this
     * member's), team keys unless this is a personal call they don't cover.
     *
     * @param  list<string>  $providers
     * @return list<CredentialRef>
     */
    public function candidates(array $providers, bool $personalCall): array
    {
        $includeTeam = ! $personalCall || $this->teamKeysCoverPersonalAssistants;
        $userId = $this->allowPersonalKeys ? $this->userId : null;

        if ($providers === [] || (! $includeTeam && $userId === null)) {
            return [];
        }

        return array_values(array_filter($this->credentials, fn (CredentialRef $credential): bool => in_array($credential->provider, $providers, true)
            && ($credential->personal ? $userId !== null && $credential->ownerId === $userId : $includeTeam)));
    }
}
