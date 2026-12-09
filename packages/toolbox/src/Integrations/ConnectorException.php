<?php

namespace Agent1o1\Toolbox\Integrations;

use RuntimeException;

/**
 * Domain-level connector/credential errors: an OAuth-only connector store
 * attempt, an invalid/expired OAuth state, a failed token exchange/refresh,
 * an expired or unresolvable credential at node-execution time. The app maps
 * it to a 422 response in `bootstrap/app.php`.
 */
class ConnectorException extends RuntimeException
{
    /**
     * A manual connection saved without a field its form requires.
     *
     * @param  list<string>  $labels
     */
    public static function missingFields(string $appName, array $labels): self
    {
        return new self("{$appName} needs: ".implode(', ', $labels).'.');
    }

    public static function notConfigured(string $appName): self
    {
        return new self("{$appName} isn't set up on this server yet, so it can't be connected.");
    }

    /**
     * The access token is past its expiry and can't be renewed, only the
     * member reconnecting the app fixes it.
     */
    public static function needsReconnect(?string $appName, string $connectionName): self
    {
        $app = $appName ?? 'This app';

        return new self("The {$app} connection \"{$connectionName}\" has expired. Reconnect it in Apps.");
    }
}
