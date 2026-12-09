<?php

namespace App\Contracts;

use App\Exceptions\ConnectorException;
use App\Services\Connectors\CredentialCheck;
use App\Services\Connectors\CredentialCheckResult;
use Illuminate\Http\Client\ConnectionException;

/**
 * An integration (the class carrying its `#[Integration]`) that knows how to
 * check one of its connected accounts really works, usually by asking the
 * provider who the account belongs to. `ConnectorCredentialTester` finds it
 * by the connector's key; an integration without it is judged on whether
 * its access token can be fetched.
 */
interface ChecksConnectorCredential
{
    /**
     * @throws ConnectorException when the account can't be used (its message is shown)
     * @throws ConnectionException when the provider can't be reached
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult;
}
