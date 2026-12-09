<?php

namespace Agent1o1\ApiClient\Retries;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * Whether, and when, a failed request is sent again.
 */
final readonly class RetryPolicy
{
    /**
     * @param  list<string>  $methods
     */
    private function __construct(
        private int $times,
        private int $sleepMilliseconds,
        private bool $onConnectionFailures,
        private int $maxRetryAfterSeconds = 0,
        private array $methods = [],
    ) {}

    public static function none(): self
    {
        return new self(0, 0, false);
    }

    /**
     * Retries a request that couldn't connect, never one the API answered.
     */
    public static function connectionFailures(int $times = 2, int $sleepMilliseconds = 400): self
    {
        return new self($times, $sleepMilliseconds, true);
    }

    /**
     * Retries a rate-limited or unavailable answer (429, 503) when the API
     * asks for a short enough wait. Only for methods that are safe to repeat.
     *
     * @param  list<string>  $methods
     */
    public static function rateLimits(int $times = 2, int $maxRetryAfterSeconds = 5, array $methods = ['GET', 'HEAD']): self
    {
        return new self($times, 1000, false, $maxRetryAfterSeconds, $methods);
    }

    public function apply(PendingRequest $request): PendingRequest
    {
        if ($this->times === 0) {
            return $request;
        }

        if ($this->onConnectionFailures) {
            return $request->retry($this->times, $this->sleepMilliseconds, fn (Throwable $e): bool => $e instanceof ConnectionException, throw: false);
        }

        return $request->retry(
            $this->times,
            fn (int $attempt, Throwable $e): int => $this->waitSeconds($e) * 1000,
            fn (Throwable $e, PendingRequest $pending, ?string $method = null): bool => $this->isRetryable($e, $method),
            throw: false,
        );
    }

    private function isRetryable(Throwable $e, ?string $method): bool
    {
        return $e instanceof RequestException
            && in_array($e->response->status(), [429, 503], true)
            && $method !== null
            && in_array(strtoupper($method), $this->methods, true)
            && $this->waitSeconds($e) <= $this->maxRetryAfterSeconds;
    }

    private function waitSeconds(Throwable $e): int
    {
        if (! $e instanceof RequestException) {
            return 1;
        }

        $header = trim($e->response->header('Retry-After'));

        return ctype_digit($header) ? max(1, (int) $header) : 1;
    }
}
