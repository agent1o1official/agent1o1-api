<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Mark as Read or Unread', 'Marks a message read or unread.', ActionEffect::Write)]
class GmailMarkReadNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'gmail.messages', 'Pick a recent email, or map a message ID from an earlier step.', '18c2f0a1b2c3d4e5')),
            'state' => Field::select('Mark as', ['read' => 'Read', 'unread' => 'Unread'], null, 'read'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $read = ($config['state'] ?? 'read') !== 'unread';

        $message = $this->post($run, '/users/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/modify', $config, $read ? ['removeLabelIds' => ['UNREAD']] : ['addLabelIds' => ['UNREAD']]);

        return ['message_id' => $message['id'] ?? $config['message_id'], 'is_read' => $read, 'label_ids' => $message['labelIds'] ?? []];
    }
}
