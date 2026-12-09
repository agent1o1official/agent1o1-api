<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Reads one contact.', ActionEffect::Read)]
class GoogleContactsGetContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'resource_name' => Field::required($this->resourceNameField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->contact($this->googleContactsClient($run, $config)->get($this->personPath($config['resource_name']), ['personFields' => self::PERSON_FIELDS]));
    }
}
