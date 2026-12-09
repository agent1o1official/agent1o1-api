<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * monday.com's GraphQL API, pinned to one API version, with the token as the
 * whole `Authorization` header. monday.com reports a refusal (a bad token, a
 * deleted board) with HTTP 200 and `errors` or an `error_message`.
 */
class MondayClient extends ApiClient
{
    public const string API_VERSION = '2024-10';

    public function name(): string
    {
        return 'monday.com';
    }

    /**
     * The message of an error monday.com reported, if it reported one.
     */
    public static function errorMessage(Response $response): mixed
    {
        $errors = $response->json('errors');

        return $response->json('error_message') ?? (is_array($errors) ? ($errors[0]['message'] ?? null) : null);
    }

    protected function baseUrl(): string
    {
        return 'https://api.monday.com/v2';
    }

    protected function authentication(): Authentication
    {
        return Authentication::headers(['Authorization' => $this->credentials->token, 'API-Version' => self::API_VERSION]);
    }

    protected function isFailure(Response $response): bool
    {
        return $response->failed() || self::errorMessage($response) !== null;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $errors = $response->json('errors');
            $code = $response->json('error_code') ?? (is_array($errors) ? ($errors[0]['extensions']['code'] ?? null) : null);
            $hint = match (true) {
                $response->status() === 401 || $code === 'UserUnauthorizedException' => ' Reconnect monday.com: the token was refused.',
                $response->status() === 429 || in_array($code, ['ComplexityException', 'RateLimitExceeded'], true) => ' monday.com is limiting the account; try again in a moment.',
                default => '',
            };
            $text = (string) (self::errorMessage($response) ?? "HTTP {$response->status()}");

            return "{$name} error: {$text}".($code ? " ({$code})" : '').(str_ends_with($text, '.') ? '' : '.').$hint;
        });
    }

    /**
     * Runs a query or mutation and returns its `data`.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function query(string $query, array $variables = []): array
    {
        return (array) ($this->ensureSuccessful($this->send('POST', '', body: ['query' => $query, 'variables' => (object) $variables]))->json('data') ?? []);
    }
}
