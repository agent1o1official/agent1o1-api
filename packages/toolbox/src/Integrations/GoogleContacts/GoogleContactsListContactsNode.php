<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Contacts', 'Lists your contacts, most recently changed first.', ActionEffect::Read)]
#[Trigger('Google Contacts: New contact', 'Starts the flow when a contact is added.', itemsPath: 'contacts', pollMinutes: 15, newestFirst: true)]
class GoogleContactsListContactsNode extends AbstractGoogleContactsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleContactsClient($run, $config)->get('/people/me/connections', [
            'personFields' => self::PERSON_FIELDS,
            'pageSize' => $config['max_results'] ?? 50,
            'sortOrder' => 'LAST_MODIFIED_DESCENDING',
        ]);

        return [
            'contacts' => array_map(fn (array $person): array => $this->contact($person), (array) ($response['connections'] ?? [])),
            'total' => (int) ($response['totalPeople'] ?? 0),
        ];
    }

    /**
     * A contact's resource name is its stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['resource_name'] ?? '');
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 200];
    }
}
