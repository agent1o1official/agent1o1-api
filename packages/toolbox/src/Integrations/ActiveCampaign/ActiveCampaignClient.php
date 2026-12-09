<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use stdClass;

/**
 * ActiveCampaign, with the API key in `Api-Token` and the account's own
 * address (stored as `api_url`). The address is checked against
 * ActiveCampaign's domains before the key is sent anywhere: a typo, or an
 * address made up to collect keys, is refused.
 */
class ActiveCampaignClient extends ApiClient
{
    public function name(): string
    {
        return 'ActiveCampaign';
    }

    /**
     * The API root for an account address, refused unless it is one of ActiveCampaign's own.
     *
     * @throws InvalidArgumentException
     */
    public static function apiRoot(string $accountUrl): string
    {
        $url = rtrim(trim($accountUrl), '/');

        return preg_match('#^https://[a-z0-9-]+\.(?:api-us1\.com|activehosted\.com|api-[a-z0-9]+\.com)$#i', $url) === 1
            ? $url.'/api/3'
            : throw new InvalidArgumentException('The ActiveCampaign account URL looks like https://youraccount.api-us1.com (Settings > Developer).');
    }

    protected function baseUrl(): string
    {
        return self::apiRoot($this->credentials->value('api_url'));
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('Api-Token', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $errors = collect((array) $response->json('errors'))->map(fn (mixed $error): string => is_array($error) ? trim((string) ($error['title'] ?? $error['detail'] ?? '')) : (string) $error)->filter()->implode('; ');
            $message = $errors !== '' ? $errors : (string) ($response->json('message') ?? "HTTP {$response->status()}");

            return "{$name} error: {$message}".(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(403, 'Check the API key and account URL on the ActiveCampaign connection.')
            ->hint(429, 'ActiveCampaign is rate limiting the account (5 requests a second); try again in a moment.');
    }

    /**
     * Null values are dropped.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null);
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
