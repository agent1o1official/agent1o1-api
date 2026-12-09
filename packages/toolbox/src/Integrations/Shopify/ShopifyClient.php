<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use stdClass;

/**
 * A Shopify store's Admin API, with the access token in
 * `X-Shopify-Access-Token`. The store (stored as `shop`) must be a
 * `name.myshopify.com` address: only that host is ever called, so a
 * connection can't point a request at another server.
 */
class ShopifyClient extends ApiClient
{
    public const string API_VERSION = '2026-04';

    public function name(): string
    {
        return 'Shopify';
    }

    /**
     * The store's `name.myshopify.com` from what was typed (a name, an address or
     * a link to the admin), or null if it isn't one.
     */
    public static function normalizeShop(string $value): ?string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('~^https?://~', '', $value) ?? $value;
        $value = explode('/', $value)[0];

        if ($value !== '' && ! str_contains($value, '.')) {
            $value .= '.myshopify.com';
        }

        return preg_match('/^[a-z0-9][a-z0-9-]*\.myshopify\.com$/', $value) === 1 ? $value : null;
    }

    /**
     * @throws InvalidArgumentException when the store address isn't one
     */
    protected function baseUrl(): string
    {
        $shop = self::normalizeShop($this->credentials->value('shop'))
            ?? throw new InvalidArgumentException('The Shopify connection needs the store address, like your-store.myshopify.com.');

        return "https://{$shop}/admin/api/".self::API_VERSION;
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-Shopify-Access-Token', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $errors = $response->json('errors');
            $message = match (true) {
                is_string($errors) => $errors,
                is_array($errors) => collect($errors)->map(fn (mixed $messages, mixed $field): string => (is_string($field) ? "{$field} " : '').implode(', ', (array) $messages))->implode('; '),
                default => "HTTP {$response->status()}",
            };

            return "{$name} error: {$message}.".($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Shopify: the access token was refused.')
            ->hint(402, 'The store\'s plan is unpaid or frozen.')
            ->hint(403, 'The app needs more access scopes (for example read_orders, write_products, read_customers).')
            ->hint(423, 'The store is locked.')
            ->hint(429, 'Shopify is rate limiting the store; try again in a moment.');
    }

    /**
     * Shopify's wire format: no nulls, and booleans as `true`/`false`.
     */
    protected function encodeQuery(array $query): array
    {
        return self::queryValues($query);
    }

    /**
     * An empty body is `{}`; otherwise null values are dropped, at any depth.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : self::withoutNulls($body);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    public static function queryValues(array $values): array
    {
        $encoded = [];

        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }

            $encoded[$key] = is_array($value) ? self::queryValues($value) : (is_bool($value) ? ($value ? 'true' : 'false') : $value);
        }

        return $encoded;
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    public static function withoutNulls(array $values): array
    {
        $kept = [];

        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }

            $kept[$key] = is_array($value) ? self::withoutNulls($value) : $value;
        }

        return $kept;
    }
}
