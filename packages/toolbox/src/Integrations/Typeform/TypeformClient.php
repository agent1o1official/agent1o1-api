<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Typeform's APIs, with a bearer token, on the US host or, for an account
 * with `region: eu`, the EU one. An error is a `description` with a list of
 * `details`.
 */
class TypeformClient extends ApiClient
{
    public function name(): string
    {
        return 'Typeform';
    }

    protected function baseUrl(): string
    {
        return $this->credentials->value('region') === 'eu' ? 'https://api.eu.typeform.com' : 'https://api.typeform.com';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $detail = collect((array) $response->json('details'))->map(fn (mixed $item): string => is_array($item) ? trim(($item['field'] ?? '').' '.($item['description'] ?? '')) : '')->filter()->implode('; ');
            $message = (string) ($response->json('description') ?? $response->json('message') ?? "HTTP {$response->status()}");

            return "{$name} error: {$message}".($detail !== '' ? " ({$detail})" : '').'.'.($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Typeform: the token was refused.')
            ->hint(403, 'The token needs more scopes (forms, responses, webhooks, workspaces).')
            ->hint(429, 'Typeform is rate limiting the account; try again in a moment.');
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
