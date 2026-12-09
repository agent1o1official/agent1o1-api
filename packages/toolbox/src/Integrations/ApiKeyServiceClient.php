<?php

namespace Agent1o1\Toolbox\Integrations;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\DownloadedFile;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Http\Exceptions\ResponseTooLarge;
use Agent1o1\Toolbox\Http\Retries\RetryPolicy;
use Agent1o1\Toolbox\Nodes\Support\FilePayload;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * A JSON API that logs in with a key or token, worded the same way for every
 * such service: the failures they all have (a refused key, no credit left, a
 * rate limit, a server error) become a sentence a person can act on, naming
 * the service and quoting its own message. A request that can't connect is
 * tried twice more.
 */
abstract class ApiKeyServiceClient extends ApiClient
{
    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(fn (string $name, string $message, string $hint, Response $response): string => self::describeFailure($name, $response));
    }

    protected function retryPolicy(): RetryPolicy
    {
        return RetryPolicy::connectionFailures(times: 2, sleepMilliseconds: 400);
    }

    protected function unreachableMessage(ConnectionException $exception): string
    {
        return "{$this->name()} could not be reached. Try again in a moment.";
    }

    /**
     * Null and empty values are dropped.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * A file from the service (a signed document, an export), within the size
     * a step may hold.
     *
     * @param  array<string, mixed>  $query
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     * @throws RuntimeException when the file is too large
     */
    public function document(string $path, array $query = []): DownloadedFile
    {
        try {
            return $this->withTimeout(60)->download($path, $query, FilePayload::MAX_BYTES, 'application/pdf');
        } catch (ResponseTooLarge $e) {
            throw new RuntimeException('The document is too large to bring into a workflow ('.round($e->bytes / 1048576, 1).' MB; the limit is '.($e->maxBytes / 1048576).' MB).', 0, $e);
        }
    }

    private static function describeFailure(string $service, Response $response): string
    {
        $detail = self::detail($response);

        return match (true) {
            in_array($response->status(), [401, 403], true) => "{$service} refused the API key{$detail}. Reconnect {$service} with a valid key that has access to this feature.",
            $response->status() === 402 => "{$service} says the account has no credit left or the plan does not include this{$detail}.",
            $response->status() === 429 => "{$service} is limiting requests{$detail}. Slow the workflow down or try again shortly.",
            in_array($response->status(), [400, 422], true) => "{$service} rejected the request{$detail}.",
            $response->status() === 404 => "{$service} found nothing for that request{$detail}.",
            default => "{$service} returned an error (HTTP {$response->status()}){$detail}.",
        };
    }

    /**
     * The service's own message, from wherever it puts it, as ": message".
     */
    private static function detail(Response $response): string
    {
        $body = $response->json();

        $message = is_array($body)
            ? ($body['message'] ?? $body['error']['message'] ?? $body['error_message'] ?? $body['detail'] ?? (is_string($body['error'] ?? null) ? $body['error'] : null) ?? $body['errors'][0]['details'] ?? $body['errors'][0]['message'] ?? null)
            : null;

        return is_string($message) && $message !== '' ? ': '.mb_substr($message, 0, 200) : '';
    }
}
