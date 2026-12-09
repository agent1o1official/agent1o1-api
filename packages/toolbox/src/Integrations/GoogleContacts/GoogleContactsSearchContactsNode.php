<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Contacts', 'Finds contacts by name, email address or phone number.', ActionEffect::Read)]
class GoogleContactsSearchContactsNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Search for', 'Part of a name, an email address or a phone number.', 'ada@example.com')),
            'max_results' => Field::integer('Max results', null, 10, 1, 30),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleContactsClient($run, $config)->get('/people:searchContacts', [
            'query' => $config['query'],
            'readMask' => self::PERSON_FIELDS,
            'pageSize' => $config['max_results'] ?? 10,
        ]);

        return ['contacts' => array_map(
            fn (array $result): array => $this->contact((array) ($result['person'] ?? [])),
            (array) ($response['results'] ?? []),
        )];
    }
}
