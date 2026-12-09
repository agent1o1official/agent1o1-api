<?php

namespace Agent1o1\Toolbox\Integrations\BraveSearch;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Web', 'Searches the web and returns the top results: title, address and a short description of each.', ActionEffect::Read)]
class BraveSearchWebNode extends AbstractBraveSearchNode
{
    public function configSchema(): array
    {
        return ['type' => 'object', 'required' => ['query'], 'properties' => $this->searchFields()];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = $this->searchQuery($config);
        $body = $this->braveSearchClient($run, $config)->get('/web/search', $query);

        return $this->shape((array) ($body['web']['results'] ?? []), $query['q']);
    }
}
