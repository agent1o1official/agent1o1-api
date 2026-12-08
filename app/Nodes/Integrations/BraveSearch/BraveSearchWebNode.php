<?php

namespace App\Nodes\Integrations\BraveSearch;

use Agent1o1\NodeKit\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Search Web', 'Searches the web and returns the top results: title, address and a short description of each.', ActionEffect::Read)]
class BraveSearchWebNode extends AbstractBraveSearchNode
{
    public function configSchema(): array
    {
        return ['type' => 'object', 'required' => ['query'], 'properties' => $this->searchFields()];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $query = $this->searchQuery($config);
        $body = $this->call($run, $config, 'GET', self::API_URL.'/web/search', query: $query);

        return $this->shape((array) ($body['web']['results'] ?? []), $query['q']);
    }
}
