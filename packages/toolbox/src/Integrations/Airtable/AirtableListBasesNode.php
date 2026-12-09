<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bases', 'Lists the bases the token can see.', ActionEffect::Read)]
class AirtableListBasesNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bases = [];
        $offset = null;

        do {
            $page = $this->airtable($run, $config, 'GET', '/meta/bases', ['offset' => $offset]);
            array_push($bases, ...array_values(array_filter((array) ($page['bases'] ?? []), 'is_array')));
            $offset = $page['offset'] ?? null;
        } while ($offset !== null && count($bases) < 1000);

        return ['bases' => array_map(fn (array $base): array => ['id' => $base['id'] ?? null, 'name' => $base['name'] ?? null, 'permission' => $base['permissionLevel'] ?? null], $bases), 'count' => count($bases)];
    }
}
