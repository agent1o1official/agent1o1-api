<?php

namespace App\Nodes\Integrations\Tavily;

use Agent1o1\NodeKit\Attributes\Integration;
use App\Contracts\DeclaresEffect;
use App\Contracts\DeclaresOutputSchema;
use App\Contracts\NodeContract;
use App\Nodes\Concerns\DescribedByAttributes;
use App\Nodes\Integrations\Concerns\CallsApiKeyService;

/**
 * Shared by the Tavily nodes: a search API built for AI, which returns the
 * relevant text of each page and, optionally, a short answer. The key goes in
 * a bearer header.
 */
#[Integration(key: 'tavily', name: 'Tavily')]
abstract class AbstractTavilyNode implements DeclaresEffect, DeclaresOutputSchema, NodeContract
{
    use CallsApiKeyService;
    use DescribedByAttributes;

    protected const string API_URL = 'https://api.tavily.com';

    protected function serviceName(): string
    {
        return 'Tavily';
    }

    protected function authenticate(string $key, array $headers, array $query): array
    {
        return [[...$headers, 'Authorization' => 'Bearer '.$key], $query];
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
