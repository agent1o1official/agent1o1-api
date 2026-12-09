<?php

namespace Agent1o1\Toolbox\Integrations\BraveSearch;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search News', 'Searches recent news articles and returns the headlines, addresses, sources and how old each is.', ActionEffect::Read)]
class BraveSearchNewsNode extends AbstractBraveSearchNode
{
    public function configSchema(): array
    {
        return ['type' => 'object', 'required' => ['query'], 'properties' => $this->searchFields()];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = $this->searchQuery($config);
        $body = $this->braveSearchClient($run, $config)->get('/news/search', $query);

        return $this->shape((array) ($body['results'] ?? []), $query['q']);
    }
}
