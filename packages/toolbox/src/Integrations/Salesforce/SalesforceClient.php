<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * A Salesforce org's REST API, with a session token and the org's own
 * address (stored as `instance`, from the login). Paths are under
 * `/services/data/{version}`, except a full `/services/…` path from a paging
 * link. An error is a list whose first entry has a `message` and an
 * `errorCode`.
 */
class SalesforceClient extends ApiClient
{
    public const string VERSION = 'v62.0';

    public function name(): string
    {
        return 'Salesforce';
    }

    protected function baseUrl(): string
    {
        return $this->credentials->value('instance').'/services/data/'.self::VERSION;
    }

    public function url(string $path): string
    {
        return str_starts_with($path, '/services/') ? $this->credentials->value('instance').$path : parent::url($path);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $first = (array) ($response->json('0') ?? $response->json() ?? []);
            $message = (string) ($first['message'] ?? $first['error_description'] ?? "HTTP {$response->status()}");
            $code = $first['errorCode'] ?? $first['error'] ?? null;

            return "{$name} error: ".mb_substr($message, 0, 400).($code ? " ({$code})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Salesforce: the session was refused.')
            ->hint(403, 'The run-as user of the connected app is not allowed to do that.');
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
