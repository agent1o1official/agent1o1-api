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
    public function __construct(public readonly string $channel, public readonly string $method, public readonly string $error, public readonly ?int $retryAfter = null)
    {
        parent::__construct("{$channel} {$method} failed: {$error}");
    }

    public function isRateLimited(): bool
    {
        return $this->retryAfter !== null;
    }
}
