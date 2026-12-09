<?php

namespace Agent1o1\Toolbox\Http\Retries;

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
     * Methods that can be sent twice without doing twice what they do.
     */
    private const array SAFE_METHODS = ['GET', 'HEAD'];

    /**
     * @param  list<string>  $methods
     */
    private function __construct(
        private int $times,
        private int $sleepMilliseconds,
        private bool $onConnectionFailures,
        private int $maxRetryAfterSeconds = 0,
        private array $methods = [],
        private bool $safe = false,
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

    /**
     * What every client does unless it says otherwise: retries what cannot
     * have done anything yet, never what may already have. A rate limit
     * (429) is retried for any method, since the API refused the request;
     * an unavailable API (503) or a failed connection only for reads, since
     * a write may have arrived. A wait longer than `$maxRetryAfterSeconds`
     * is not waited for.
     */
    public static function safe(int $times = 3, int $maxRetryAfterSeconds = 5, int $sleepMilliseconds = 500): self
    {
        return new self($times, $sleepMilliseconds, false, $maxRetryAfterSeconds, self::SAFE_METHODS, safe: true);
    }

    public function apply(PendingRequest $request, ?string $requestMethod = null): PendingRequest
    {
        if ($this->times === 0) {
            return $request;
        }

        if ($this->safe) {
            return $request->retry(
                $this->times,
                fn (int $attempt, Throwable $e): int => $e instanceof RequestException ? $this->waitSeconds($e) * 1000 : $this->sleepMilliseconds * $attempt,
                fn (Throwable $e, PendingRequest $pending, ?string $method = null): bool => $this->isSafeToRetry($e, $method ?? $requestMethod),
                throw: false,
            );
        }

        if ($this->onConnectionFailures) {
            return $request->retry(
                $this->times,
                $this->sleepMilliseconds,
                fn (Throwable $e, PendingRequest $pending, ?string $method = null): bool => $e instanceof ConnectionException && $this->isSafeMethod($method ?? $requestMethod),
                throw: false,
            );
        }

        return $request->retry(
            $this->times,
            fn (int $attempt, Throwable $e): int => $this->waitSeconds($e) * 1000,
            fn (Throwable $e, PendingRequest $pending, ?string $method = null): bool => $this->isRetryable($e, $method ?? $requestMethod),
            throw: false,
        );
    }

    private function isSafeToRetry(Throwable $e, ?string $method): bool
    {
        $isRead = $this->isSafeMethod($method);

        if ($e instanceof ConnectionException) {
            return $isRead;
        }

        if (! $e instanceof RequestException || $this->waitSeconds($e) > $this->maxRetryAfterSeconds) {
            return false;
        }

        return match ($e->response->status()) {
            429 => true,
            503 => $isRead,
            default => false,
        };
    }

    private function isRetryable(Throwable $e, ?string $method): bool
    {
        return $e instanceof RequestException
            && in_array($e->response->status(), [429, 503], true)
            && $method !== null
            && in_array(strtoupper($method), $this->methods, true)
            && $this->waitSeconds($e) <= $this->maxRetryAfterSeconds;
    }

    private function isSafeMethod(?string $method): bool
    {
        return $method !== null && in_array(strtoupper($method), self::SAFE_METHODS, true);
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
