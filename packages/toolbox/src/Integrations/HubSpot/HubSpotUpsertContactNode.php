<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create or Update Contact', 'Updates the contact with this email address, or creates one. Safe to run twice.', ActionEffect::External)]
class HubSpotUpsertContactNode extends AbstractHubSpotNode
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
        $email = strtolower($this->requiredString($config, 'email', 'The email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("\"{$email}\" is not an email address.");
        }

        $properties = $this->properties([...$config, 'email' => $email], ['email' => 'email', 'first_name' => 'firstname', 'last_name' => 'lastname', 'phone' => 'phone', 'company' => 'company', 'job_title' => 'jobtitle', 'lifecycle_stage' => 'lifecyclestage', 'owner_id' => 'hubspot_owner_id']);
        $result = $this->hubspot($run, $config, 'POST', '/crm/v3/objects/contacts/batch/upsert', [], ['inputs' => [['id' => $email, 'idProperty' => 'email', 'properties' => $properties]]]);
        $record = (array) (($result['results'] ?? [])[0] ?? []);

        return [...$this->shapeRecord($record), 'created' => (bool) ($record['new'] ?? false)];
    }
}
