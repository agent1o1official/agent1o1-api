<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Contact', 'Changes a contact. Fields you leave empty stay as they are; an email or phone you set replaces the old ones.', ActionEffect::Write)]
class GoogleContactsUpdateContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'resource_name' => Field::required($this->resourceNameField()),
            ...$this->personFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $path = $this->personPath($config['resource_name']);
        $body = $this->personBody($config);

        if ($body === []) {
            throw new InvalidArgumentException('Google Contacts: choose at least one field to change.');
        }

        // An update must carry the contact's current etag, or Google refuses it as stale.
        $current = $this->googleContactsClient($run, $config)->get($path, ['personFields' => 'metadata']);

        $query = http_build_query(['updatePersonFields' => implode(',', array_keys($body)), 'personFields' => self::PERSON_FIELDS]);

        return $this->contact($this->googleContactsClient($run, $config)->patch("{$path}:updateContact?{$query}", [...$body, 'etag' => $current['etag'] ?? null]));
    }
}
