<?php

namespace Agent1o1\Toolbox\Integrations\Concerns;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Integrations\Google\GoogleOAuthClient;

/**
 * For the integration classes that implement `ChecksConnectorCredential`.
 */
trait ChecksGoogleCredential
{
    /**
     * Asks Google whose token it is. Every Google integration shares this check.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = GoogleOAuthClient::withToken('')->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/tokeninfo', ['access_token' => $check->accessToken()]);

        if ($response->status() === 400) {
            return $check->rejected();
        }

        return $check->fromResponse($response, $response->json('email'));
    }
}
