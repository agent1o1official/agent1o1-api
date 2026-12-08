<?php

namespace App\Nodes\Integrations\BraveSearch;

use Agent1o1\NodeKit\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Search News', 'Searches recent news articles and returns the headlines, addresses, sources and how old each is.', ActionEffect::Read)]
class BraveSearchNewsNode extends AbstractBraveSearchNode
{
    public function configSchema(): array
    {
        return ['type' => 'object', 'required' => ['query'], 'properties' => $this->searchFields()];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $query = $this->searchQuery($config);
        $body = $this->call($run, $config, 'GET', self::API_URL.'/news/search', query: $query);

        return $this->shape((array) ($body['results'] ?? []), $query['q']);
    }
}
