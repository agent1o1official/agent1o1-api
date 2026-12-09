<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Contact', 'Adds a contact.', ActionEffect::Write)]
class GoogleContactsCreateContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            ...$this->personFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = $this->personBody($config);

        if ($body === []) {
            throw new InvalidArgumentException('Google Contacts: fill in at least a name, an email address or a phone number.');
        }

        return $this->contact($this->googleContactsClient($run, $config)->post('/people:createContact?'.http_build_query(['personFields' => self::PERSON_FIELDS]), $body));
    }
}
