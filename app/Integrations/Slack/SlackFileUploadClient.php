<?php

namespace App\Integrations\Slack;

use Agent1o1\ApiClient\ApiClient;
use Agent1o1\ApiClient\Authentication;
use Agent1o1\ApiClient\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * The one-off address `files.getUploadURLExternal` hands out: it takes a
 * file's bytes as they are, needs no token and is called by its full URL.
 */
class SlackFileUploadClient extends ApiClient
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
