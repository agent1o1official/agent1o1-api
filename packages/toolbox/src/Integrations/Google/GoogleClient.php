<?php

namespace Agent1o1\Toolbox\Integrations\Google;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use stdClass;

/**
 * A Google JSON API, with the connected account's OAuth token. Google
 * reports a failure with an HTTP status and the detail under
 * `error.message`; the error names the endpoint that failed. An empty body
 * is sent as `{}`, and a successful delete comes back as an empty array.
 */
abstract class GoogleClient extends ApiClient
{
    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::endpoint('error.message');
    }

    /**
     * Null and empty values are dropped.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * `[]` is not a JSON object, so an empty body goes as `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }

    /**
     * A response that is not JSON (a caption track, say), as text.
     *
     * @param  array<string, mixed>  $query
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function text(string $path, array $query = []): string
    {
        return $this->ensureSuccessful($this->send('GET', $path, $query), $path)->body();
    }
}
