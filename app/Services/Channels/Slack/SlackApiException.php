<?php

namespace App\Services\Channels\Slack;

use App\Services\Channels\ChannelApiException;

/**
 * Slack answered `ok: false` (`$error` is Slack's code, e.g.
 * `channel_not_found`) or rate-limited the call (`$retryAfter` seconds).
 */
class SlackApiException extends ChannelApiException
{
    /**
     * Errors that mean the install itself is gone, not this one call.
     */
    private const array REVOKED = ['account_inactive', 'invalid_auth', 'not_authed', 'token_revoked', 'token_expired', 'team_not_found'];

    public function __construct(string $method, string $error, ?int $retryAfter = null)
    {
        parent::__construct('slack', $method, $error, $retryAfter);
    }

    public function isRevoked(): bool
    {
        return in_array($this->error, self::REVOKED, true);
    }
}
