<?php

namespace App\Nodes\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Message', 'Retrieves a specific email message by ID.', ActionEffect::Read)]
class GmailGetMessageNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'gmail.messages', 'Pick a recent email, or map a message ID from an earlier step.', '18c2f0a1b2c3d4e5')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->get($run, "/users/me/messages/{$config['message_id']}", $config);
    }
}
