<?php

namespace App\Integrations\OAuth;

use Agent1o1\ApiClient\ApiClient;
use Agent1o1\ApiClient\Authentication;
use Agent1o1\ApiClient\BodyFormat;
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
     * A provider that never answers the connection is given up on sooner
     * than one that is slow to issue the token.
     */
    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->connectTimeout(10);
    }
}
