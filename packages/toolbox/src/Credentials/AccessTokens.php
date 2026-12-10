<?php

namespace Agent1o1\Toolbox\Credentials;

use Agent1o1\Toolbox\Integrations\ConnectorException;

/**
 * Turns a stored connector credential into a token a provider will accept,
 * refreshing an OAuth token that is about to expire. The app implements it.
 */
interface AccessTokens
{
    /**
     * @throws ConnectorException when the credential holds no usable token
     */
    public function accessToken(ConnectorCredential $credential, bool $markUsed = true): string;
}
