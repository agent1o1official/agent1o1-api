<?php

namespace App\Nodes\Integrations\Apollo;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Apollo\ApolloClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared by the Apollo nodes: enrich a person or a company with what Apollo
 * knows. The key goes in the x-api-key header. Each enrichment spends Apollo
 * credits on the account that owns the key.
 */
#[Integration(key: 'apollo', name: 'Apollo')]
abstract class AbstractApolloNode implements DeclaresEffect, DeclaresOutputSchema, NodeContract
{
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The Apollo client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function apolloClient(RunContext $run, array $config): ApolloClient
    {
        return ApolloClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * A bare domain, taken from a domain or a web address.
     */
    protected function domain(mixed $value): ?string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('#^[a-z]+://#', '', $value) ?? $value;
        $value = preg_replace('#^www\.#', '', explode('/', $value)[0]) ?? $value;

        return preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $value) === 1 ? $value : null;
    }
}
