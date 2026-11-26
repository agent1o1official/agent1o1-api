<?php

namespace App\Services\Channels;

use RuntimeException;

/**
 * A channel's API refused a call: `$error` is its reason (Slack's error code,
 * `http_403`, …) and `$retryAfter` the seconds to wait when it was rate
 * limited, so callers can retry later rather than give up.
 */
class ChannelApiException extends RuntimeException
{
    /** The `$error` of a call that timed out or never connected. */
    public const string CONNECTION_FAILED = 'connection_failed';

    public function __construct(public readonly string $channel, public readonly string $method, public readonly string $error, public readonly ?int $retryAfter = null)
    {
        parent::__construct("{$channel} {$method} failed: {$error}");
    }

    public function isRateLimited(): bool
    {
        return $this->retryAfter !== null;
    }

    /**
     * Whether the same call may well work in a moment: a rate limit, the
     * channel's own outage (a 5xx) or a connection that never got through.
     */
    public function isRetryable(): bool
    {
        return $this->isRateLimited()
            || $this->error === self::CONNECTION_FAILED
            || preg_match('/^http_5\d\d$/', $this->error) === 1;
    }
}
