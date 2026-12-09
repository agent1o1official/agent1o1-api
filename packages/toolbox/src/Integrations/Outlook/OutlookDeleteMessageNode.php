<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Message', 'Deletes a message.', ActionEffect::Destructive)]
class OutlookDeleteMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->delete($run, '/me/messages/'.rawurlencode((string) $config['message_id']), $config);
    }
}
