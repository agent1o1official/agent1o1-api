<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Kit (formerly ConvertKit) API v4, with the API key in `X-Kit-Api-Key`.
 * An error is a list of `errors`, or a `message`.
 */
class KitClient extends ApiClient
{
    public function name(): string
    {
        return 'Kit';
    }

    protected function baseUrl(): string
    {
        return 'https://api.kit.com/v4';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-Kit-Api-Key', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::named()
            ->readMessageUsing(function (Response $response): string {
                $errors = array_filter((array) $response->json('errors'), 'is_string');

                return $errors !== [] ? implode('; ', $errors) : (string) ($response->json('message') ?? $response->json('error') ?? "HTTP {$response->status()}");
            })
            ->hint(401, 'Reconnect Kit: the API key was refused.')
            ->hint(429, 'Kit is rate limiting the account; try again in a moment.');
    }

    /**
     * Null values are dropped; an empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
