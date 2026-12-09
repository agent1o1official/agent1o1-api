<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Mark as Read or Unread', 'Marks a message read or unread.', ActionEffect::Write)]
class OutlookMarkReadNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'state' => Field::select('Mark as', ['read' => 'Read', 'unread' => 'Unread'], null, 'read'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $read = ($config['state'] ?? 'read') !== 'unread';

        $this->patch($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message'), $config, ['isRead' => $read]);

        return ['message_id' => trim((string) $config['message_id']), 'is_read' => $read];
    }
}
