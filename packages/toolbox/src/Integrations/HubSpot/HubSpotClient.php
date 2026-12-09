<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * HubSpot, with a private app's token. An error is a `message` with a
 * `category`.
 */
class HubSpotClient extends ApiClient
{
    public function name(): string
    {
        return 'HubSpot';
    }

    protected function baseUrl(): string
    {
        return 'https://api.hubapi.com';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? "HTTP {$response->status()}");
            $category = $response->json('category');

            return "{$name} error: ".mb_substr($message, 0, 400).($category ? " ({$category})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect HubSpot: the token was refused.')
            ->hint(403, 'The private app does not have the scope this needs: edit it in HubSpot > Settings > Private Apps.')
            ->hint(429, 'HubSpot is rate limiting the account; try again in a moment.');
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
