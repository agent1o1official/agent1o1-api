<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Subscriber', 'Adds a person to a mailing list.', ActionEffect::External)]
class ZohoCampaignsAddSubscriberNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'list_key' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'extra' => Field::advanced(Field::json('More fields (JSON)', 'By field label, e.g. {"Company Name": "Acme"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->key($config, 'list_key', 'The mailing list');
        $email = $this->email($config);
        $extra = is_string($config['extra'] ?? null) ? (trim($config['extra']) === '' ? [] : json_decode($config['extra'], true)) : (array) ($config['extra'] ?? []);

        if (! is_array($extra) || ($extra !== [] && array_is_list($extra))) {
            throw new InvalidArgumentException('The more fields must be a JSON object, e.g. {"Company Name": "Acme"}.');
        }

        $this->campaigns($run, $config, 'POST', 'json/listsubscribe', [
            'listkey' => $list,
            'contactinfo' => json_encode(array_filter([...$extra, 'Contact Email' => $email, 'First Name' => $config['first_name'] ?? null, 'Last Name' => $config['last_name'] ?? null], fn (mixed $value): bool => filled($value))),
        ]);

        return ['subscribed' => true, 'email' => $email, 'list_key' => $list];
    }
}
