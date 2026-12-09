<?php

namespace Agent1o1\Toolbox\Http\Events;

use Agent1o1\Toolbox\Http\ApiClient;

/**
 * Dispatched once per call an API client makes, whatever came of it, so an
 * app can watch each provider's time, failures and rate limits. Retries
 * are counted in the time of the call they belong to. The URL is not kept:
 * some APIs carry a key in it.
 */
final readonly class ApiCallFinished
{
    /**
     * @param  string  $client  the client's name, such as "Slack"
     * @param  class-string<ApiClient>  $clientClass
     * @param  int|null  $status  null when the API could not be reached
     * @param  bool  $failed  whether the client counts the answer as a failure (Slack's `ok: false` included)
     */
    public function __construct(
        public string $client,
        public string $clientClass,
        public string $method,
        public string $host,
        public ?int $status,
        public bool $failed,
        public float $milliseconds,
    ) {}

    public function unreachable(): bool
    {
        return $this->status === null;
    }

    public function rateLimited(): bool
    {
        return $this->status === 429;
    }
}
