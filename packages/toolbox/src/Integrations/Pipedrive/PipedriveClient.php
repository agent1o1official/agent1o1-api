<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Pipedrive API v1, with the API token in `x-api-token`. Booleans in the
 * query are 1 and 0; a reply with `success: false` is a failure whatever
 * its status, worded from `error` and `error_info`.
 */
class PipedriveClient extends ApiClient
{
    public function name(): string
    {
        return 'Pipedrive';
    }

    protected function baseUrl(): string
    {
        return 'https://api.pipedrive.com/v1';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('x-api-token', $this->credentials->token);
    }

    protected function isFailure(Response $response): bool
    {
        return parent::isFailure($response) || $response->json('success') === false;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('error') ?? "HTTP {$response->status()}");
            $info = $response->json('error_info');

            return "{$name} error: ".mb_substr($message, 0, 300).(str_ends_with($message, '.') ? '' : '.').(is_string($info) && $info !== '' ? ' '.mb_substr($info, 0, 200) : '').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Pipedrive: the API token was refused.')
            ->hint(403, 'This Pipedrive user is not allowed to do that.')
            ->hint(429, 'Pipedrive is rate limiting the account; try again in a moment.');
    }

    protected function encodeQuery(array $query): array
    {
        return array_map(fn (mixed $value): mixed => is_bool($value) ? (int) $value : $value, parent::encodeQuery($query));
    }

    /**
     * Null values are dropped; an empty body is still an object.
     */
    protected function encodeBody(array $body): array|object
    {
        return (object) array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
