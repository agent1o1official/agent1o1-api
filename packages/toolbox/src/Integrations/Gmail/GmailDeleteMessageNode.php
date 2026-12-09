<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Message', 'Moves a message to trash.', ActionEffect::Destructive)]
class GmailDeleteMessageNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'gmail.messages', 'Pick a recent email, or map a message ID from an earlier step.', '18c2f0a1b2c3d4e5')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->post($run, "/users/me/messages/{$config['message_id']}/trash", $config);

        return ['trashed' => true, 'message_id' => $config['message_id']];
    }
}
