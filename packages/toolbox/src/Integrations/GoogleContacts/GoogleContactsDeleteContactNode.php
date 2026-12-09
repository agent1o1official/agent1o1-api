<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Deletes a contact.', ActionEffect::Destructive)]
class GoogleContactsDeleteContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'resource_name' => Field::required($this->resourceNameField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->googleContactsClient($run, $config)->delete($this->personPath($config['resource_name']).':deleteContact');

        return ['deleted' => true, 'resource_name' => $config['resource_name']];
    }
}
