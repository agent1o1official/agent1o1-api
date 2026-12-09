<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Properties', 'Lists the properties of contacts, companies, deals or tickets, with their internal names and types.', ActionEffect::Read)]
class HubSpotListPropertiesNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::select('Of', ['contacts' => 'Contacts', 'companies' => 'Companies', 'deals' => 'Deals', 'tickets' => 'Tickets'], null, 'contacts'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->objectOf($config);
        $properties = array_values(array_filter((array) ($this->hubspot($run, $config, 'GET', "/crm/v3/properties/{$object}")['results'] ?? []), 'is_array'));

        return ['properties' => array_map(fn (array $property): array => ['name' => $property['name'] ?? null, 'label' => $property['label'] ?? null, 'type' => $property['type'] ?? null, 'group' => $property['groupName'] ?? null, 'options' => array_values(array_map(fn (array $option): array => ['value' => $option['value'] ?? null, 'label' => $option['label'] ?? null], array_filter((array) ($property['options'] ?? []), 'is_array')))], $properties), 'count' => count($properties)];
    }
}
