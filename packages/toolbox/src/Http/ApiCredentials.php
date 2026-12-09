<?php

namespace Agent1o1\Toolbox\Http;

/**
 * What a client logs in with: a token (an access token, API key or bot
 * token) and any other stored fields the API needs, such as a region,
 * a shop address or an account id. The caller fetches these; the client
 * never does.
 */
final readonly class ApiCredentials
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $token,
        public array $data = [],
    ) {}

    /**
     * A stored field as a string, untrimmed; empty when it isn't there.
     */
    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
