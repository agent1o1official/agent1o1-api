<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Company', 'Changes a company\'s properties. Only what is filled in changes.', ActionEffect::Write)]
class HubSpotUpdateCompanyNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Company id', 'The id from a previous step (a number).', '51')),
            'name' => Field::text('Name', null, 'Acme Inc.'),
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
        $id = $this->numericId($config, 'record_id', 'The company');
        $properties = $this->properties($config, ['name' => 'name', 'domain' => 'domain', 'industry' => 'industry', 'phone' => 'phone', 'city' => 'city', 'country' => 'country', 'owner_id' => 'hubspot_owner_id']);

        if ($properties === []) {
            throw new InvalidArgumentException('Change at least one property.');
        }

        return $this->shapeRecord($this->hubspot($run, $config, 'PATCH', "/crm/v3/objects/companies/{$id}", [], ['properties' => $properties]));
    }
}
