<?php

namespace App\Nodes\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Contact', 'Reads one contact.', ActionEffect::Read)]
class GoogleContactsGetContactNode extends AbstractGoogleContactsNode
{
    protected function configFields(): array
    {
        return [
            'resource_name' => Field::required($this->resourceNameField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->contact($this->googleContactsClient($run, $config)->get($this->personPath($config['resource_name']), ['personFields' => self::PERSON_FIELDS]));
    }
}
