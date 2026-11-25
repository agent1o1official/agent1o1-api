<?php

namespace App\Services\Channels\Slack;

use RuntimeException;

/**
 * Slack answered `ok: false` (`$error` is Slack's code, e.g.
 * `channel_not_found`) or rate-limited the call (`$retryAfter` seconds).
 */
class SlackApiException extends RuntimeException
{
    /**
     * Errors that mean the install itself is gone, not this one call.
     */
    private const array REVOKED = ['account_inactive', 'invalid_auth', 'not_authed', 'token_revoked', 'token_expired', 'team_not_found'];

    public function __construct(public readonly string $method, public readonly string $error, public readonly ?int $retryAfter = null)
    {
        parent::__construct("Slack {$method} failed: {$error}");
    }

    public function isRateLimited(): bool
    {
        return $this->retryAfter !== null;
    }

    public function isRevoked(): bool
    {
        return in_array($this->error, self::REVOKED, true);
    }
}
