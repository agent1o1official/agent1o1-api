<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\PendingRequest;
use stdClass;

/**
 * Notion's API, pinned to version 2022-06-28. Errors carry `code` and
 * `message`; an empty body is sent as `{}`.
 */
class NotionClient extends ApiClient
{
    public const string VERSION = '2022-06-28';

    public function name(): string
    {
        return 'Notion';
    }

    protected function baseUrl(): string
    {
        return 'https://api.notion.com/v1';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::endpoint('message');
    }

    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->withHeaders(['Notion-Version' => self::VERSION]);
    }

    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
