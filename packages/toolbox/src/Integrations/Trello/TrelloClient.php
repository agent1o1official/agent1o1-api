<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Trello's REST API. The app key (stored as `app_key`) and the token go in
 * the query of every request, first; booleans are sent as `true` and
 * `false`.
 */
class TrelloClient extends ApiClient
{
    public function name(): string
    {
        return 'Trello';
    }

    protected function baseUrl(): string
    {
        return 'https://api.trello.com/1';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = trim((string) ($response->json('message') ?? $response->json('error') ?? $response->body())) ?: "HTTP {$response->status()}";

            return "{$name} error: ".mb_substr($message, 0, 300).(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Trello: the key or token was refused, or it has no access to this.')
            ->hint(429, 'Trello is rate limiting the account; try again in a moment.');
    }

    protected function encodeQuery(array $query): array
    {
        $query = array_map(fn (mixed $value): mixed => is_bool($value) ? ($value ? 'true' : 'false') : $value, parent::encodeQuery($query));

        return ['key' => $this->credentials->value('app_key'), 'token' => $this->credentials->token, ...$query];
    }

    /**
     * Null values are dropped.
     */
    protected function encodeBody(array $body): array
    {
        return array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
