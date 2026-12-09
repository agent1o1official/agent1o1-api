<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * Klaviyo's JSON:API, pinned to revision 2024-10-15, with a private API key.
 * Every request says it is JSON:API, in both directions; errors are a list
 * of `detail`s.
 */
class KlaviyoClient extends ApiClient
{
    public function name(): string
    {
        return 'Klaviyo';
    }

    protected function baseUrl(): string
    {
        return 'https://a.klaviyo.com/api';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('Authorization', 'Klaviyo-API-Key '.$this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::named()
            ->readMessageUsing(fn (Response $response): string => collect((array) $response->json('errors'))->map(fn (mixed $error): string => is_array($error) ? trim((string) ($error['detail'] ?? $error['title'] ?? '')) : '')->filter()->unique()->implode('; '))
            ->hint(401, 'Reconnect Klaviyo: the API key was refused.')
            ->hint(403, 'The API key needs more access (give it the scope this step uses).')
            ->hint(429, 'Klaviyo is rate limiting the account; try again in a moment.');
    }

    public const string REVISION = '2024-10-15';

    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->replaceHeaders(['revision' => self::REVISION, 'Accept' => 'application/vnd.api+json', 'Content-Type' => 'application/vnd.api+json']);
    }

    protected function jsonContentType(): string
    {
        return 'application/vnd.api+json';
    }
}
