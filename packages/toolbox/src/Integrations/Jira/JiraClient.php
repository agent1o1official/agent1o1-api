<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Jira Cloud through Atlassian's API gateway, with an OAuth token. A site's
 * APIs sit under `/ex/jira/{cloud id}`. Jira says what went wrong in
 * `errorMessages` and `errors` (by field); the error names the endpoint.
 */
class JiraClient extends ApiClient
{
    public const string JSON = 'application/json';

    public function name(): string
    {
        return 'Jira';
    }

    /**
     * The path of a site's REST API (`api` for Jira's own, `servicedesk` for
     * Service Management's).
     */
    public static function sitePath(string $cloudId, string $api = 'api'): string
    {
        return "/ex/jira/{$cloudId}/".($api === 'servicedesk' ? 'rest/servicedeskapi' : 'rest/api/3');
    }

    protected function baseUrl(): string
    {
        return 'https://api.atlassian.com';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response, string $path): string {
            $errors = (array) $response->json('errors', []);
            $messages = array_merge(
                array_map('strval', (array) $response->json('errorMessages', [])),
                array_map(fn (mixed $message, string|int $field): string => "{$field}: {$message}", $errors, array_keys($errors)),
            );

            if ($messages === [] && is_string($response->json('message'))) {
                $messages[] = $response->json('message');
            }

            return "{$name} API error [{$path}]: ".($messages === [] ? "HTTP {$response->status()}" : implode('; ', $messages));
        });
    }
}
