<?php

namespace Agent1o1\Toolbox\Tests\Http\Fixtures;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * An API with errors of its own wording that name the endpoint, its own
 * words for a failed connection, and `{}` for an empty body.
 */
class WordedClient extends ApiClient
{
    public function name(): string
    {
        return 'Worded';
    }

    protected function baseUrl(): string
    {
        return 'https://worded.test/v2';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(fn (string $name, string $message, string $hint, Response $response, string $path): string => "{$name} [{$path}] said {$message}", 'error.message');
    }

    protected function unreachableMessage(ConnectionException $exception): string
    {
        return "{$this->name()} is down.";
    }

    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
