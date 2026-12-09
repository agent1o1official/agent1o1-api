<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Contact', 'Creates a contact. Properties not in the fields below go in the JSON map.', ActionEffect::External)]
class HubSpotCreateContactNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'phone' => Field::advanced(Field::text('Phone')),
            'company' => Field::advanced(Field::text('Company name')),
            'job_title' => Field::advanced(Field::text('Job title')),
            'lifecycle_stage' => Field::advanced(Field::select('Lifecycle stage', ['subscriber' => 'Subscriber', 'lead' => 'Lead', 'marketingqualifiedlead' => 'Marketing qualified lead', 'salesqualifiedlead' => 'Sales qualified lead', 'opportunity' => 'Opportunity', 'customer' => 'Customer', 'evangelist' => 'Evangelist', 'other' => 'Other'])),
            'owner_id' => $this->ownerField(),
            'properties' => $this->extraPropertiesField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $properties = $this->properties($config, ['email' => 'email', 'first_name' => 'firstname', 'last_name' => 'lastname', 'phone' => 'phone', 'company' => 'company', 'job_title' => 'jobtitle', 'lifecycle_stage' => 'lifecyclestage', 'owner_id' => 'hubspot_owner_id']);

        if ($properties === []) {
            throw new InvalidArgumentException('Give at least one property for the contact.');
        }

        $record = $this->hubspot($run, $config, 'POST', '/crm/v3/objects/contacts', [], ['properties' => $properties]);

        return $this->shapeRecord($record);
    }
}
