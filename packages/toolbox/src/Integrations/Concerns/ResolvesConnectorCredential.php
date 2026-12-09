<?php

namespace Agent1o1\Toolbox\Integrations\Concerns;

use Agent1o1\Toolbox\Credentials\ResolvesCredentials;
use Agent1o1\Toolbox\Http\ApiCredentials;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * Shared by every integration node to turn a step's `config` into a usable
 * access token, tenant-scoped by the run it executes in: see
 * `ResolvesCredentials` (the app's `ConnectorCredentialResolver`) for the
 * lookup and default rules. A node's `category()` doubles as its connector
 * key.
 */
trait ResolvesConnectorCredential
{
    /**
     * @param  array<string, mixed>  $config
     */
    protected function resolveAccessToken(RunContext $run, array $config): string
    {
        return app(ResolvesCredentials::class)->accessToken(
            $this->category(),
            $run->workspaceId(),
            $run->triggeredById(),
            $config,
        );
    }

    /**
     * What an API client logs in with: the access token, plus the account's
     * other stored fields when `$withData` is set (a region, a shop address).
     *
     * @param  array<string, mixed>  $config
     */
    protected function resolveApiCredentials(RunContext $run, array $config, bool $withData = false): ApiCredentials
    {
        return new ApiCredentials(
            $this->resolveAccessToken($run, $config),
            $withData ? $this->resolveCredentialData($run, $config) : [],
        );
    }

    /**
     * Every stored field of the step's account, for apps whose login is more
     * than a token.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function resolveCredentialData(RunContext $run, array $config): array
    {
        return app(ResolvesCredentials::class)->credentialData(
            $this->category(),
            $run->workspaceId(),
            $run->triggeredById(),
            $config,
        );
    }

    /**
     * The account picker every integration node's `configSchema()` starts
     * with, plus the legacy raw `access_token` field (hidden from the
     * editor, still honoured at run time).
     *
     * @return array<string, array<string, mixed>>
     */
    protected function credentialFields(): array
    {
        return [
            'credential_id' => Field::credential($this->category()),
            'access_token' => Field::hidden('Legacy raw access token. Prefer connecting an account instead.'),
        ];
    }
}
