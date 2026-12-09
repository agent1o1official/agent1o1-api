<?php

namespace Agent1o1\Toolbox\Http\Exceptions;

use Illuminate\Http\Client\Response;

/**
 * The API refused the request for being over its rate limit (HTTP 429).
 */
class ApiRateLimited extends ApiRequestFailed
{
    /**
     * Seconds the API asked to wait (`Retry-After`), when it said.
     */
    public readonly ?int $retryAfter;

    public function __construct(string $message, Response $response)
    {
        parent::__construct($message, $response);

        $header = trim($response->header('Retry-After'));
        $this->retryAfter = ctype_digit($header) ? (int) $header : null;
    }
}
