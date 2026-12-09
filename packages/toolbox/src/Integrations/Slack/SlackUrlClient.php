<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * The one-off addresses Slack hands out, called by their full URL with no
 * token: the upload slot from `files.getUploadURLExternal`, which takes a
 * file's bytes as they are, and a button click's `response_url`. An error
 * is the upload's, the only one that is checked.
 */
class SlackUrlClient extends ApiClient
{
    public function name(): string
    {
        return 'Slack';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function timeout(): int
    {
        return 60;
    }

    protected function acceptsJson(): bool
    {
        return false;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(fn (string $name, string $message, string $hint, Response $response): string => "{$name} API error [file upload]: the upload address answered {$response->status()}.");
    }
}
