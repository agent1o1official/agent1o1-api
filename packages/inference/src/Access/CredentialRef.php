<?php

namespace Agent1o1\Inference\Access;

/**
 * A working provider key as routing needs it, without the secret: which
 * provider, whose (team or personal), and when an OAuth token runs out.
 * The key itself is read only when a call is actually made on it.
 */
final readonly class CredentialRef
{
    public function __construct(
        public string $id,
        public string $provider,
        public bool $personal,
        public ?string $ownerId,
        public bool $isDefault,
        public int $createdAt,
        public ?int $tokenExpiresAt,
    ) {}

    public function expiresWithin(int $seconds): bool
    {
        return $this->tokenExpiresAt !== null && $this->tokenExpiresAt <= now()->getTimestamp() + $seconds;
    }
}
