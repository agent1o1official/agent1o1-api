<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Recently Changed Contacts', 'Lists the contacts that were added or edited most recently.', ActionEffect::Read)]
#[Trigger('Google Contacts: Contact added or updated', 'Starts the flow when a contact is added or edited.', itemsPath: 'contacts', pollMinutes: 15, newestFirst: true)]
class GoogleContactsListUpdatedContactsNode extends AbstractGoogleContactsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'max_results' => Field::integer('Max results', null, 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleContactsClient($run, $config)->get('/people/me/connections', [
            'personFields' => self::PERSON_FIELDS,
            'pageSize' => $config['max_results'] ?? 25,
            'sortOrder' => 'LAST_MODIFIED_DESCENDING',
        ]);

        return ['contacts' => array_map(fn (array $person): array => $this->contact($person), (array) ($response['connections'] ?? []))];
    }

    /**
     * A contact is a new item each time it changes: Google gives it a new
     * etag with every edit.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['resource_name'], $item['etag']) ? $item['resource_name'].':'.$item['etag'] : '';
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 100];
    }
}
