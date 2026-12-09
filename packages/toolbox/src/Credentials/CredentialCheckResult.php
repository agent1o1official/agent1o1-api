<?php

namespace Agent1o1\Toolbox\Credentials;

/**
 * The outcome of checking a connected account, and whose account it is when
 * the provider said.
 */
final readonly class CredentialCheckResult
{
    public function __construct(
        public bool $ok,
        public string $message,
        public ?string $account = null,
    ) {}
}
