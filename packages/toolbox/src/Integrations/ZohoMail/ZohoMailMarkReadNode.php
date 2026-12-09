<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Mark Read or Unread', 'Marks a message as read or unread.', ActionEffect::Write)]
class ZohoMailMarkReadNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'folder_id' => Field::required($this->folderField()),
            'message_id' => Field::required(Field::text('Message id', 'From a previous step (a long number).')),
            'unread' => Field::advanced(Field::boolean('Mark as unread', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $folder = $this->numericId($config, 'folder_id', 'The folder');
        $id = $this->numericId($config, 'message_id', 'The message');
        $unread = (bool) ($config['unread'] ?? false);

        $this->account($run, $config, 'PUT', '/updatemessage', [], ['mode' => $unread ? 'markAsUnread' : 'markAsRead', 'messageId' => [$id], 'folderId' => $folder]);

        return ['id' => $id, 'unread' => $unread];
    }
}
