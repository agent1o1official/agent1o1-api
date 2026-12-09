<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Linear's GraphQL API, with an OAuth token or a personal API key. Linear
 * reports a failed query with `errors`, often with HTTP 200; their messages
 * (the one meant for people, when there is one) are the error.
 */
class LinearClient extends ApiClient
{
    public function name(): string
    {
        return 'Linear';
    }

    protected function baseUrl(): string
    {
        return 'https://api.linear.app/graphql';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $errors = (array) ($response->json('errors') ?? []);

            if ($errors === []) {
                return "{$name} API error: HTTP {$response->status()}.";
            }

            return "{$name} API error: ".collect($errors)->map(fn (mixed $error): string => (string) ($error['extensions']['userPresentableMessage'] ?? $error['message'] ?? 'Unknown error'))->unique()->implode('; ');
        });
    }
}
