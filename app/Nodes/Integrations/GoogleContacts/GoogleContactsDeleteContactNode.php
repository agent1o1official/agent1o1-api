<?php

namespace App\Nodes\Integrations\GoogleContacts;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Contact', 'Deletes a contact.', ActionEffect::Destructive)]
class GoogleContactsDeleteContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'resource_name' => Field::required($this->resourceNameField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $this->delete($run, $this->personPath($config['resource_name']).':deleteContact', $config);

        return ['deleted' => true, 'resource_name' => $config['resource_name']];
    }
}
