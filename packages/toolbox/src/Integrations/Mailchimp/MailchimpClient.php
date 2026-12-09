<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use stdClass;

/**
 * Mailchimp, with basic auth and the API key as the password. The key ends
 * with the data center the account lives on (`…-us21`), which decides the
 * host. An error is a `detail` (or `title`) with a list of field `errors`.
 */
class MailchimpClient extends ApiClient
{
    public function name(): string
    {
        return 'Mailchimp';
    }

    /**
     * The API host for a key, from the data center it ends with.
     *
     * @throws InvalidArgumentException when the key has none
     */
    public static function hostFor(string $apiKey): string
    {
        $datacenter = str_contains($apiKey, '-') ? substr((string) strrchr($apiKey, '-'), 1) : '';

        return preg_match('/^[a-z]{2,4}\d{1,3}$/', $datacenter) === 1
            ? "https://{$datacenter}.api.mailchimp.com/3.0"
            : throw new InvalidArgumentException('A Mailchimp API key ends with its data center, like -us21. Copy the whole key.');
    }

    protected function baseUrl(): string
    {
        return self::hostFor($this->credentials->token);
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic('flows', $this->credentials->token);
    }

    protected function timeout(): int
    {
        return 60;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $detail = collect((array) $response->json('errors'))->map(fn (mixed $item): string => is_array($item) ? trim(($item['field'] ?? '').' '.($item['message'] ?? '')) : '')->filter()->implode('; ');
            $message = (string) ($response->json('detail') ?? $response->json('title') ?? "HTTP {$response->status()}");

            return "{$name} error: {$message}".($detail !== '' ? " ({$detail})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Mailchimp: the API key was refused.')
            ->hint(429, 'Mailchimp is rate limiting the account; try again in a moment.');
    }

    /**
     * Null values are dropped.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null);
    }

    /**
     * An empty body is `{}`; otherwise null values are dropped.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
