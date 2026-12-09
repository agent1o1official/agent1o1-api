<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create List', 'Creates a contact list in a folder.', ActionEffect::Write)]
class BrevoCreateListNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
            'folder_id' => Field::required(Field::dynamic('Folder', 'brevo.folders', 'The folder to create it in.', 'Your lists', type: 'integer')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->requiredString($config, 'name', 'The name');
        $created = (array) $this->brevo($run, $config, 'POST', '/contacts/lists', ['name' => $name, 'folderId' => $this->numericId($config, 'folder_id', 'The folder')]);

        return ['id' => $created['id'] ?? null, 'name' => $name];
    }
}
