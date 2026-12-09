<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Mailgun, with basic auth (`api` and the key) on the host of the account's
 * region (stored as `region`: the EU has its own). Mailgun takes forms, a
 * list value once per item, and paths carry their own API version.
 */
class MailgunClient extends ApiClient
{
    public const string FORM = 'application/x-www-form-urlencoded';

    public function name(): string
    {
        return 'Mailgun';
    }

    /**
     * The API host for a region.
     */
    public static function hostFor(string $region): string
    {
        return strtolower($region) === 'eu' ? 'api.eu.mailgun.net' : 'api.mailgun.net';
    }

    /**
     * Form encoding that sends a list value once per item and drops nulls and
     * empty values; booleans are `yes`/`no`.
     *
     * @param  array<string, mixed>  $fields
     */
    public static function form(array $fields): string
    {
        $pairs = [];

        foreach ($fields as $name => $value) {
            foreach (is_array($value) && array_is_list($value) ? $value : [$value] as $item) {
                if ($item !== null && $item !== '') {
                    $pairs[] = rawurlencode((string) $name).'='.rawurlencode(is_bool($item) ? ($item ? 'yes' : 'no') : (is_array($item) ? (string) json_encode($item) : (string) $item));
                }
            }
        }

        return implode('&', $pairs);
    }

    protected function baseUrl(): string
    {
        return 'https://'.self::hostFor($this->credentials->value('region'));
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic('api', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? $response->json('error') ?? "HTTP {$response->status()}");

            return "{$name} error: {$message}".(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Mailgun: the API key was refused (the EU region uses a different host from the US).')
            ->hint(429, 'Mailgun is rate limiting the account; try again in a moment.');
    }

    /**
     * The query is encoded like a form.
     */
    protected function queryString(array $query): ?string
    {
        return self::form($query);
    }

    /**
     * Sends fields as a form, or no body when there are none to send.
     *
     * @param  array<string, mixed>|null  $form
     * @param  array<string, mixed>  $query
     */
    public function sendForm(string $method, string $path, ?array $form = null, array $query = []): Response
    {
        return $form === null
            ? $this->send($method, $path, $query)
            : $this->sendBody($method, $path, self::form($form), self::FORM, $query);
    }
}
