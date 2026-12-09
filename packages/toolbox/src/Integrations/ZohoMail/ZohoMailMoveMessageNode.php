<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Message', 'Moves a message to another folder.', ActionEffect::Write)]
class ZohoMailMoveMessageNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'folder_id' => Field::required($this->folderField('From folder')),
            'message_id' => Field::required(Field::text('Message id', 'From a previous step (a long number).')),
            'destination_id' => Field::required($this->folderField('To folder')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $folder = $this->numericId($config, 'folder_id', 'The folder');
        $id = $this->numericId($config, 'message_id', 'The message');
        $destination = $this->numericId($config, 'destination_id', 'The destination folder');

        $this->account($run, $config, 'PUT', '/updatemessage', [], ['mode' => 'moveMessage', 'messageId' => [$id], 'folderId' => $folder, 'destfolderId' => $destination]);

        return ['moved' => true, 'id' => $id, 'folder_id' => $destination];
    }
}
