<?php

namespace App\Integrations\GitHub;

use Agent1o1\ApiClient\ApiClient;
use Agent1o1\ApiClient\Errors\ErrorFormat;
use Illuminate\Http\Client\PendingRequest;
use stdClass;

/**
 * GitHub's REST API, pinned to version 2022-11-28. Errors carry a top-level
 * `message`; an empty body is sent as `{}`.
 */
class GitHubClient extends ApiClient
{
    public function name(): string
    {
        return 'GitHub';
    }

    protected function baseUrl(): string
    {
        return 'https://api.github.com';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::endpoint('message');
    }

    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->replaceHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28']);
    }

    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
