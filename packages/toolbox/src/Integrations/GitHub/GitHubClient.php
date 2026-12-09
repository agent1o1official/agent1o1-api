<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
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

    /**
     * Without a token, GitHub is asked anonymously, which reaches public
     * repositories at a lower rate limit.
     */
    protected function authentication(): Authentication
    {
        return $this->credentials->token === '' ? Authentication::none() : Authentication::bearer($this->credentials->token);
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
