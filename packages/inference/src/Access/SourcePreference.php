<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Enums\ModelSourceKind;

/**
 * Where a model should run, as a workspace, agent or workflow step chose it:
 * Automatic (the operator's order), one platform route, or the own key for a
 * provider. `strict` forbids falling back to any other source.
 */
final readonly class SourcePreference
{
    private function __construct(
        public ModelSourceKind $kind,
        public ?string $routeId = null,
        public ?string $provider = null,
        public bool $strict = false,
    ) {}

    public static function automatic(): self
    {
        return new self(ModelSourceKind::Automatic);
    }

    public static function platform(string $routeId, bool $strict = false): self
    {
        return new self(ModelSourceKind::Platform, routeId: $routeId, strict: $strict);
    }

    public static function ownKey(string $provider, bool $strict = false): self
    {
        return new self(ModelSourceKind::OwnKey, provider: $provider, strict: $strict);
    }

    /**
     * From a stored `{route_id?, own_key_provider?, automatic?, strict?}`; null
     * when it names nothing (an agent's "use the workspace's choice").
     *
     * @param  array<string, mixed>|null  $stored
     */
    public static function fromArray(?array $stored): ?self
    {
        $strict = (bool) ($stored['strict'] ?? false);

        return match (true) {
            is_string($stored['route_id'] ?? null) && $stored['route_id'] !== '' => self::platform($stored['route_id'], $strict),
            is_string($stored['own_key_provider'] ?? null) && $stored['own_key_provider'] !== '' => self::ownKey($stored['own_key_provider'], $strict),
            ($stored['automatic'] ?? false) === true => self::automatic(),
            default => null,
        };
    }

    public function isAutomatic(): bool
    {
        return $this->kind === ModelSourceKind::Automatic;
    }

    /**
     * @return array{route_id: ?string, own_key_provider: ?string, automatic: bool, strict: bool}
     */
    public function toArray(): array
    {
        return ['route_id' => $this->routeId, 'own_key_provider' => $this->provider, 'automatic' => $this->isAutomatic(), 'strict' => $this->strict];
    }
}
