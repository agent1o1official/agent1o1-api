<?php

namespace Agent1o1\Toolbox\Http;

use Illuminate\Http\Client\PendingRequest;

/**
 * How a request proves who it is: a bearer token, headers, basic auth, a
 * query parameter, or nothing.
 */
final readonly class Authentication
{
    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $query
     * @param  array{0: string, 1: string}|null  $basic
     */
    private function __construct(
        private ?string $bearer = null,
        private array $headers = [],
        private array $query = [],
        private ?array $basic = null,
    ) {}

    public static function bearer(string $token): self
    {
        return new self(bearer: $token);
    }

    public static function header(string $name, string $value): self
    {
        return new self(headers: [$name => $value]);
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function headers(array $headers): self
    {
        return new self(headers: $headers);
    }

    public static function basic(string $username, string $password): self
    {
        return new self(basic: [$username, $password]);
    }

    public static function query(string $name, string $value): self
    {
        return new self(query: [$name => $value]);
    }

    public static function none(): self
    {
        return new self;
    }

    /**
     * Applies the credentials to the request and its query.
     *
     * @param  array<string, mixed>  $query
     * @return array{0: PendingRequest, 1: array<string, mixed>}
     */
    public function apply(PendingRequest $request, array $query): array
    {
        if ($this->bearer !== null) {
            $request = $request->withToken($this->bearer);
        }

        if ($this->basic !== null) {
            $request = $request->withBasicAuth(...$this->basic);
        }

        if ($this->headers !== []) {
            $request = $request->withHeaders($this->headers);
        }

        return [$request, $this->query === [] ? $query : [...$query, ...$this->query]];
    }
}
