<?php

namespace App\Nodes\Integrations\Concerns;

use App\Integrations\Google\GoogleOAuthClient;
use App\Services\Connectors\CredentialCheck;
use App\Services\Connectors\CredentialCheckResult;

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
