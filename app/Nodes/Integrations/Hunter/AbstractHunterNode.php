<?php

namespace App\Nodes\Integrations\Hunter;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Hunter\HunterClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use InvalidArgumentException;

/**
 * Shared by the Hunter nodes: find and check professional email addresses and
 * look up a company from its domain. The key goes in the X-API-KEY header.
 * Every call spends Hunter credits, so each is a Read that costs the account
 * something; it is the account's own key, never ours.
 */
#[Integration(key: 'hunter', name: 'Hunter')]
abstract class AbstractHunterNode implements DeclaresEffect, DeclaresOutputSchema, NodeContract
{
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The Hunter client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function hunterClient(RunContext $run, array $config): HunterClient
    {
        return HunterClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * A bare domain, taken from a domain, an address or an email.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function domain(array $config, string $key = 'domain'): string
    {
        $value = strtolower(trim((string) ($config[$key] ?? '')));
        $value = preg_replace('#^[a-z]+://#', '', $value) ?? $value;
        $value = str_contains($value, '@') ? substr($value, (int) strrpos($value, '@') + 1) : $value;
        $value = preg_replace('#^www\.#', '', explode('/', $value)[0]) ?? $value;

        if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $value) !== 1) {
            throw new InvalidArgumentException('Give a company domain such as acme.com.');
        }

        return $value;
    }

    /**
     * What a call returns under `data`.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function data(array $body): array
    {
        return (array) ($body['data'] ?? []);
    }

    protected function percent(mixed $score): ?int
    {
        return is_numeric($score) ? (int) $score : null;
    }
}
