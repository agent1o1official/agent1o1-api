<?php

namespace Agent1o1\Toolbox\Credentials;

/**
 * Finds the connected account a step uses and logs in with it. The app
 * implements it on top of its stored credentials, always scoped to the
 * workspace, so a node never reads another workspace's account.
 */
interface ResolvesCredentials
{
    /**
     * A usable access token for the account the step's config picks, or the
     * default account when it picks none. A raw `access_token` in the config
     * (from before accounts could be connected) counts unless
     * `$allowRawToken` is false.
     *
     * @param  array<string, mixed>  $config
     */
    public function accessToken(string $connectorKey, string $workspaceId, ?string $userId, array $config, bool $allowRawToken = true): string;

    /**
     * Every stored field of that account, for apps whose login is more than a
     * token. `$markUsed` records the use on the account; a lookup that isn't
     * a real use (the editor's option lists) passes false.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function credentialData(string $connectorKey, string $workspaceId, ?string $userId, array $config, bool $markUsed = true): array;
}
