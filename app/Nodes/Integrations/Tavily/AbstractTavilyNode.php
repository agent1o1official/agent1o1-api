<?php

namespace App\Nodes\Integrations\Tavily;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Tavily\TavilyClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared by the Tavily nodes: a search API built for AI, which returns the
 * relevant text of each page and, optionally, a short answer. The key goes in
 * a bearer header.
 */
#[Integration(key: 'tavily', name: 'Tavily')]
abstract class AbstractTavilyNode implements DeclaresEffect, DeclaresOutputSchema, NodeContract
{
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The Tavily client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function tavilyClient(RunContext $run, array $config): TavilyClient
    {
        return TavilyClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * A list setting as clean strings.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    protected function strings(array $config, string $key): array
    {
        $items = is_array($config[$key] ?? null) ? $config[$key] : preg_split('/[\r\n,]+/', (string) ($config[$key] ?? ''));

        return array_values(array_unique(array_filter(array_map(fn (mixed $item): string => trim((string) $item), $items ?: []), fn (string $item): bool => $item !== '')));
    }
}
