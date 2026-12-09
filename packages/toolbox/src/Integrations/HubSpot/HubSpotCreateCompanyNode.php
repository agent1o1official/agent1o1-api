<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Company', 'Creates a company. Properties not in the fields below go in the JSON map.', ActionEffect::External)]
class HubSpotCreateCompanyNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme Inc.')),
            'domain' => Field::text('Website domain', null, 'acme.com'),
            'industry' => Field::advanced(Field::text('Industry', 'HubSpot\'s value, e.g. COMPUTER_SOFTWARE.')),
            'phone' => Field::advanced(Field::text('Phone')),
            'city' => Field::advanced(Field::text('City')),
            'country' => Field::advanced(Field::text('Country')),
            'owner_id' => $this->ownerField(),
            'properties' => $this->extraPropertiesField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $properties = $this->properties($config, ['name' => 'name', 'domain' => 'domain', 'industry' => 'industry', 'phone' => 'phone', 'city' => 'city', 'country' => 'country', 'owner_id' => 'hubspot_owner_id']);

        if ($properties === []) {
            throw new InvalidArgumentException('Give at least one property for the company.');
        }

        $record = $this->hubspot($run, $config, 'POST', '/crm/v3/objects/companies', [], ['properties' => $properties]);

        return $this->shapeRecord($record);
    }
}
