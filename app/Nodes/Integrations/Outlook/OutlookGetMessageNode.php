<?php

namespace App\Nodes\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Message', 'Gets one message, with its plain-text body.', ActionEffect::Read)]
class OutlookGetMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->get($run, '/me/messages/'.rawurlencode((string) $config['message_id']), $config);
    }
}
