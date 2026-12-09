<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Audience', 'Creates an audience. Mailchimp requires a postal address and a reminder of why people are on it.', ActionEffect::Write)]
class MailchimpCreateAudienceNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
            'permission_reminder' => Field::required(Field::text('Permission reminder', 'Why people are on the list, shown in every email.', 'You signed up on our website.')),
            'from_name' => Field::required(Field::text('Default From name', null, 'Acme')),
            'from_email' => Field::required(Field::text('Default From email', null, 'hello@acme.com')),
            'subject' => Field::text('Default subject', null, 'News from Acme'),
            'company' => Field::required(Field::text('Company')),
            'address' => Field::required(Field::text('Address')),
            'city' => Field::required(Field::text('City')),
            'state' => Field::required(Field::text('State or region')),
            'zip' => Field::required(Field::text('Postal code')),
            'country' => Field::required(Field::text('Country', 'Two-letter code.', 'US')),
            'double_opt_in' => Field::boolean('Ask new subscribers to confirm', 'Double opt-in.'),
            'language' => Field::advanced(Field::text('Language', null, 'en')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = (array) $this->mailchimp($run, $config, 'POST', '/lists', [
            'name' => $this->requiredString($config, 'name', 'The name'),
            'permission_reminder' => $this->requiredString($config, 'permission_reminder', 'The permission reminder'),
            'email_type_option' => false,
            'double_optin' => filter_var($config['double_opt_in'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'contact' => [
                'company' => $this->requiredString($config, 'company', 'The company'),
                'address1' => $this->requiredString($config, 'address', 'The address'),
                'city' => $this->requiredString($config, 'city', 'The city'),
                'state' => $this->requiredString($config, 'state', 'The state'),
                'zip' => $this->requiredString($config, 'zip', 'The postal code'),
                'country' => strtoupper($this->requiredString($config, 'country', 'The country')),
            ],
            'campaign_defaults' => [
                'from_name' => $this->requiredString($config, 'from_name', 'The From name'),
                'from_email' => $this->email(['e' => $config['from_email'] ?? ''], 'e'),
                'subject' => (string) ($config['subject'] ?? ''),
                'language' => (string) ($config['language'] ?? 'en'),
            ],
        ]);

        return $this->shapeList($list);
    }
}
