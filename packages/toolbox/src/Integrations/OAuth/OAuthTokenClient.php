<?php

namespace Agent1o1\Toolbox\Integrations\OAuth;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Http\Retries\RetryPolicy;
use Illuminate\Http\Client\PendingRequest;

/**
 * Any provider's OAuth token endpoint, called by its full URL. Most take
 * the app's client id and secret in a form body with the grant; given
 * `basic_username` and `basic_password`, the client sends them as HTTP
 * Basic credentials instead.
 */
class OAuthTokenClient extends ApiClient
{
    public function name(): string
    {
        return 'The OAuth provider';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        $username = $this->credentials->value('basic_username');

        return $username === '' ? Authentication::none() : Authentication::basic($username, $this->credentials->value('basic_password'));
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    /**
     * Never retried: a provider that rotates refresh tokens may have spent
     * the one sent even when it answers with an error, and a second try
     * with it would then fail for good.
     */
    protected function retryPolicy(): RetryPolicy
    {
        return RetryPolicy::none();
    }

    /**
     * A provider that never answers the connection is given up on sooner
     * than one that is slow to issue the token.
     */
    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->connectTimeout(10);
    }
}
