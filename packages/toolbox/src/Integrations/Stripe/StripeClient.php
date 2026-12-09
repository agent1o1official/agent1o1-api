<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Stripe, with a secret (or restricted) key, acting on a Connect account when
 * one is stored as `account`. Stripe takes forms; its wire format has no
 * nulls and words for booleans. An error is an `error.message` naming the
 * `error.param` it is about.
 */
class StripeClient extends ApiClient
{
    public function name(): string
    {
        return 'Stripe';
    }

    /**
     * Stripe's wire format: no nulls, words for booleans, the rest as it is.
     *
     * @param  array<int|string, mixed>  $params
     * @return array<int|string, mixed>
     */
    public static function wireFormat(array $params): array
    {
        $encoded = [];

        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }

            $encoded[$key] = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_array($value) => self::wireFormat($value),
                default => $value,
            };
        }

        return $encoded;
    }

    protected function baseUrl(): string
    {
        return 'https://api.stripe.com/v1';
    }

    protected function authentication(): Authentication
    {
        $account = $this->credentials->value('account');

        return Authentication::headers(array_filter([
            'Authorization' => 'Bearer '.$this->credentials->token,
            'Stripe-Account' => $account !== '' ? $account : null,
        ]));
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('error.message') ?? "HTTP {$response->status()}");
            $param = $response->json('error.param');

            return "{$name} error: {$message}".(is_string($param) && $param !== '' ? " (field: {$param})" : '').'.'.($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Stripe: the key was refused.')
            ->hint(403, 'The key can\'t do this. A restricted key needs permission for this resource.')
            ->hint(429, 'Stripe is rate limiting the account; try again in a moment.');
    }

    protected function encodeQuery(array $query): array
    {
        return self::wireFormat($query);
    }

    protected function encodeBody(array $body): array|object
    {
        return self::wireFormat($body);
    }
}
