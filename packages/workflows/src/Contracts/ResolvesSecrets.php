<?php

namespace Agent1o1\Workflows\Contracts;

use Agent1o1\Workflows\ResolvedSecrets;

/**
 * The workspace's stored secrets and variables that a step's config refers
 * to (`{{secrets.KEY}}`, `{{vars.KEY}}`). The app keeps them.
 */
interface ResolvesSecrets
{
    /**
     * The values the config refers to, which of them are secret, and the keys
     * the workspace does not have.
     *
     * @param  array<string, mixed>  $config
     */
    public function forConfig(string $workspaceId, array $config): ResolvedSecrets;

    /**
     * The keys each top-level config field refers to that the workspace does
     * not have, for pointing a publish error at the right field.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, array<int, string>> field => missing keys
     */
    public function missingByField(string $workspaceId, array $config): array;
}
