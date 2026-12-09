<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Objects', 'Lists the objects in the org you can create records of, standard and custom.', ActionEffect::Read)]
class SalesforceListObjectsNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $objects = array_values(array_filter((array) ($this->salesforce($run, $config, 'GET', '/sobjects')['sobjects'] ?? []), fn (mixed $object): bool => is_array($object) && ($object['createable'] ?? false)));

        return ['objects' => array_map(fn (array $object): array => ['name' => $object['name'] ?? null, 'label' => $object['label'] ?? null, 'custom' => (bool) ($object['custom'] ?? false)], $objects), 'count' => count($objects)];
    }
}
