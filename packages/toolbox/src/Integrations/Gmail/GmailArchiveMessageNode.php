<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Archive Message', 'Takes a message out of the inbox. It stays in All Mail.', ActionEffect::Write)]
class GmailArchiveMessageNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'gmail.messages', 'Pick a recent email, or map a message ID from an earlier step.', '18c2f0a1b2c3d4e5')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $message = $this->post($run, '/users/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/modify', $config, ['removeLabelIds' => ['INBOX']]);

        return ['archived' => true, 'message_id' => $message['id'] ?? $config['message_id'], 'label_ids' => $message['labelIds'] ?? []];
    }
}
